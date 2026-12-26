// Shared ACP login for the test-environment scripts.
//
// Credentials:
//   WSC_ADMIN_USER      user name (default: TestAdmin, the account created by install-wsc.cjs)
//   WSC_ADMIN_PASSWORD  password (default: contents of $WSC_TESTENV_STATE/admin-password)
// The password is never printed. For an external instance, pass both variables, e.g.
//   WSC_ADMIN_USER=claude_test WSC_ADMIN_PASSWORD="$WSC_TEST_ADMIN_PASSWORD" node … https://host
'use strict';
const fs = require('fs');
const path = require('path');

const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';

function credentials() {
  const user = process.env.WSC_ADMIN_USER || 'TestAdmin';
  const password = process.env.WSC_ADMIN_PASSWORD !== undefined && process.env.WSC_ADMIN_PASSWORD !== ''
    ? process.env.WSC_ADMIN_PASSWORD
    : fs.readFileSync(path.join(STATE, 'admin-password'), 'utf8').trim();
  return { user, password };
}

// Opens <base>/acp/ and logs in if the login form is shown (or confirms the password of a frontend session). Throws if the form is still shown afterwards.
async function acpLogin(page, base) {
  await page.goto(`${base}/acp/`);
  if (await page.locator('input[name=password]').count()) {
    const { user, password } = credentials();
    // ein im Frontend angemeldeter Benutzer bestätigt im ACP nur sein Passwort (kein Feld für den Benutzernamen)
    if (await page.locator('input[name=username]').count()) await page.fill('input[name=username]', user);
    await page.fill('input[name=password]', password);
    // Das XSRF-Token trägt erst das Skript des Core ein; vorher abgeschickt, zeigt WoltLab das Formular erneut
    await page.waitForFunction(() => [...document.querySelectorAll('form input[name=t]')].every((e) => e.value !== ''));
    await Promise.all([page.waitForLoadState('load'), page.click('form [type=submit]')]);
    await page.waitForLoadState('networkidle');
    if (await page.locator('input[name=password]').count()) {
      throw new Error(`ACP login as "${user}" failed (login form still shown)`);
    }
  }
}

module.exports = { STATE, credentials, acpLogin };
