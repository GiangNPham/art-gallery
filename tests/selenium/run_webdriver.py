"""Run this project's Selenium IDE commands with Chrome WebDriver."""
import argparse
import base64
import getpass
import json
import re
import time
from pathlib import Path

from selenium import webdriver
from selenium.common.exceptions import StaleElementReferenceException, WebDriverException
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

HERE = Path(__file__).resolve().parent
VARIABLE = re.compile(r'\$\{([A-Za-z_][A-Za-z0-9_]*)\}')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--suite', choices=['all'], default='all')
    parser.add_argument('--url', default='http://localhost/artwork/')
    args = parser.parse_args()
    user = input('Admin username: ')
    password = getpass.getpass('Admin password: ')
    config = {'adminUser': user, 'adminPassword': password,
              'imagePath': str(HERE / 'test-image.png')}
    project = json.loads((HERE / 'art-gallery-tests.side').read_text())
    tests = {t['name']: t for t in project['tests']}
    suite = project['suites'][0]
    by_id = {t['id']: t for t in project['tests']}
    output = HERE / 'results' / time.strftime('%Y%m%d-%H%M%S')
    output.mkdir(parents=True)
    options = webdriver.ChromeOptions()
    # Suppress breach alerts for coursework credentials in this test browser only.
    options.add_experimental_option('prefs', {
        'profile.password_manager_leak_detection': False,
    })
    driver = webdriver.Chrome(options=options)
    variables = {}
    results = []
    evidence = []
    assertions = []
    expressions = {}

    def capture(test, label):
        group = {'A': 'a-artists', 'B': 'b-paintings',
                 'C': 'c-errors'}.get(test['name'][0], 'setup')
        folder = output / group
        folder.mkdir(exist_ok=True)
        filename = re.sub(r'[^A-Za-z0-9_-]+', '-', test['name'])
        path = folder / (filename + '-' + label + '.png')
        checks = [dict(item) for item in assertions[-4:]]
        # This panel is explicitly test evidence, not a website success message.
        # Native browser validation bubbles are absent from CDP screenshots.
        panel = driver.execute_script("""
            const panel = document.createElement('section');
            panel.style.cssText = 'background:#f0f6ff;color:#14243a;padding:24px;'
                + 'border:4px solid #315f9d;font:16px/1.5 Arial,sans-serif;'
                + 'position:relative;z-index:2147483647;overflow-wrap:anywhere;';
            const line = (text, bold=false) => {
                const p = document.createElement('div');
                p.textContent = text;
                if (bold) p.style.fontWeight = 'bold';
                panel.appendChild(p);
            };
            line('SELENIUM EVIDENCE — ' + arguments[0], true);
            line('Checkpoint: ' + arguments[1]);
            line('Automation checks below; final test status is in results.json.');
            for (const check of arguments[2]) {
                line(check.status + ': ' + check.description, true);
                line('Expected: ' + check.expected + ' | Actual: ' + check.actual);
            }
            for (const e of document.querySelectorAll('main input, main select, main textarea')) {
                if (e.willValidate && !e.validity.valid)
                    line('Browser validation [' + e.name + ']: ' + e.validationMessage);
            }
            document.body.prepend(panel);
            return panel;
        """, test['name'], label, checks)
        try:
            metrics = driver.execute_cdp_cmd('Page.getLayoutMetrics', {})
            size = metrics['cssContentSize']
            screenshot = driver.execute_cdp_cmd('Page.captureScreenshot', {
                'format': 'png', 'captureBeyondViewport': True,
                'clip': {'x': 0, 'y': 0, 'width': size['width'],
                         'height': size['height'], 'scale': 1}})
            path.write_bytes(base64.b64decode(screenshot['data']))
        finally:
            driver.execute_script('arguments[0].remove();', panel)
        evidence.append({'screenshot': str(path.relative_to(output)),
                         'checkpoint': label, 'url': driver.current_url,
                         'checks': checks})

    def expand(text):
        return VARIABLE.sub(lambda m: str(variables[m[1]]), text)

    def locator(target):
        kinds = {'css': By.CSS_SELECTOR, 'name': By.NAME,
                 'id': By.ID, 'linkText': By.LINK_TEXT, 'xpath': By.XPATH}
        kind, value = target.split('=', 1)
        return kinds[kind], value

    def javascript(source):
        # Handle variables inside JS string literals, then pass bare variables
        # as WebDriver arguments, rather than inserting credentials into code.
        strings = re.compile(r'''"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*' ''', re.X)
        def literal(match):
            token = match[0]
            if not VARIABLE.search(token):
                return token
            value = json.loads(token) if token[0] == '"' else token[1:-1]
            return json.dumps(expand(value))
        source = strings.sub(literal, source)
        values = []
        def argument(match):
            values.append(variables[match[1]])
            return 'arguments[%d]' % (len(values) - 1)
        return driver.execute_script(VARIABLE.sub(argument, source), *values)

    def click_control(target):
        """Reacquire a detached node; never repeat a completed navigation."""
        location = locator(target)
        for attempt in range(3):
            element = WebDriverWait(driver, 10).until(
                EC.element_to_be_clickable(location))
            old_document = driver.find_element(By.TAG_NAME, 'html')
            try:
                navigates = driver.execute_script("""
                    const e = arguments[0];
                    if (e.closest('a[href]')) return true;
                    return !!e.form && e.type === 'submit' && e.form.checkValidity();
                """, element)
                element.click()
                if navigates:
                    WebDriverWait(driver, 10).until(
                        EC.staleness_of(old_document),
                        message='Click did not navigate: ' + target)
                    WebDriverWait(driver, 10).until(
                        lambda browser: browser.execute_script(
                            'return document.readyState') == 'complete')
                return
            except WebDriverException as error:
                detached = (isinstance(error, StaleElementReferenceException)
                            or 'does not belong to the document' in str(error))
                if not detached or attempt == 2:
                    raise
                # The click may have succeeded before Chrome lost its node.
                # Do not submit a form again if its document was replaced.
                if EC.staleness_of(old_document)(driver):
                    WebDriverWait(driver, 10).until(
                        lambda browser: browser.execute_script(
                            'return document.readyState') == 'complete')
                    return

    def run(test):
        active = []
        for position, command in enumerate(test['commands'], 1):
            operation = command['command']
            if operation == 'end':
                active.pop()
                continue
            if operation == 'if':
                enabled = all(active) and bool(javascript('return ' + command['target']))
                active.append(enabled)
                continue
            if not all(active):
                continue
            target, value = command['target'], command['value']
            try:
                if operation == 'store':
                    variables[value] = config[value] if value in config else expand(target)
                elif operation == 'run':
                    run(tests[target])
                elif operation == 'executeScript':
                    result = javascript(target)
                    if value:
                        variables[value] = result
                        expressions[value] = target
                elif operation == 'open':
                    driver.get(args.url.rstrip('/') + '/' + expand(target).lstrip('/'))
                elif operation == 'waitForElementVisible':
                    WebDriverWait(driver, int(value) / 1000).until(
                        EC.visibility_of_element_located(locator(expand(target))))
                elif operation == 'click':
                    click_control(expand(target))
                elif operation == 'type':
                    element = driver.find_element(*locator(expand(target)))
                    if element.get_attribute('type') != 'file':
                        element.clear()
                    element.send_keys(expand(value))
                elif operation == 'assert':
                    actual = variables[target]
                    actual = str(actual).lower() if isinstance(actual, bool) else str(actual)
                    expected = expand(value)
                    assertions.append({
                        'description': expressions.get(target, target),
                        'expected': expected, 'actual': actual,
                        'status': 'PASS' if actual == expected else 'FAIL'})
                    if actual != expected:
                        raise AssertionError(f'Expected {expected!r}; got {actual!r}')
                else:
                    raise ValueError('Unsupported command: ' + operation)
                if command.get('evidence'):
                    capture(test, command['evidence'])
            except Exception as error:
                raise RuntimeError(f'{test["name"]}, step {position} ({operation}): {error}') from error

    try:
        for test_id in suite['tests']:
            test = by_id[test_id]
            variables.clear()
            evidence.clear()
            assertions.clear()
            expressions.clear()
            record = {'test': test['name']}
            try:
                run(test)
                record['status'] = 'PASS'
            except Exception as error:
                record.update(status='FAIL', error=str(error),
                              url=driver.current_url,
                              temporary_artist_id=variables.get('artistId'),
                              temporary_painting_id=variables.get('paintingId'))
                (output / (test['name'].split(' - ')[0] + '-page.html')).write_text(
                    driver.page_source)
            if record['status'] == 'FAIL':
                try:
                    capture(test, 'failure')
                except Exception:
                    pass
            record['evidence'] = list(evidence)
            if evidence:
                record['screenshot'] = evidence[0]['screenshot']
            results.append(record)
            (output / 'results.json').write_text(json.dumps(results, indent=2) + '\n')
            print(record['status'], record['test'])
            if 'error' in record:
                print(record['error'])
    finally:
        driver.quit()
    print('Results:', output)
    raise SystemExit(1 if any(r['status'] == 'FAIL' for r in results) else 0)


if __name__ == '__main__':
    main()
