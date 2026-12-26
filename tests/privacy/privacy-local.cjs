'use strict';
// Export persönlicher Daten und Zusammenführen von Konten im ACP (Q1) auf einer LOKALEN Testinstanz mit dem
// Kalender-Stub, nach tests/raids/seed-local.php. Beides läuft über die echten Seiten des Core.
//   node tests/privacy/privacy-local.cjs <wsc-dir> '<JSON-Ausgabe von seed-local.php>'
// Schreibt auf der Instanz, auch direkt in die Datenbank (mysql, als root), und löscht zwei Testkonten.
const fs = require('fs');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const [WSC, seedArg] = process.argv.slice(2);
if (!seedArg) throw new Error("usage: privacy-local.cjs <wsc-dir> '<seed json>'");
const S = JSON.parse(seedArg);
const C = S.characters;
const BASE = 'http://localhost';
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '-e', query], { encoding: 'utf8' }).trim().replace(/\t/g, ' ').replace(/\n/g, ', ');
let ok = 0;
const failed = [];
const check = (name, actual, expected = true) => {
  const pass = JSON.stringify(actual) === JSON.stringify(expected);
  if (pass) ok++; else failed.push(name);
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${pass ? '' : ` (got ${JSON.stringify(actual)}, expected ${JSON.stringify(expected)})`}`);
};

// Prüfsumme des Battle.net-Kontos wie bei einer Bewerbung ohne Benutzerkonto
const hash = (accountID) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', '-r',
  `chdir($argv[1]); require 'global.php'; echo \\wcf\\system\\lootandorder\\application\\ApplicationService::hashAccount($argv[2]);`, WSC, accountID], { encoding: 'utf8' }).trim();

function seed() {
  const now = Math.floor(Date.now() / 1000);
  const application = (id, userID, accountHash, status, name) => `INSERT INTO wcf1_lootandorder_application
    (applicationID, status, accessTokenHash, accountHash, userID, region, characterName, level, classID, raceID, roles, playDays, experience, motivation, time, lastActivity, decisionTime)
    VALUES (${id}, '${status}', 'geheimerlink${id}', '${accountHash}', ${userID}, 'eu', '${name}', 42, 3, 2, 'damage', 'mon,wed', 'Erfahrung ${id}', 'Motivation ${id}', ${now}, ${now}, ${status === 'rejected' ? now : 0});`;
  // Der Export des Core liest diese Tabelle, sobald ein Paket com.woltlab.calendar installiert ist; der Ersatz hat sie nicht
  sql('CREATE TABLE IF NOT EXISTS calendar1_event (userID INT, ipAddress VARCHAR(39), time INT)');
  sql(`
    INSERT INTO wcf1_lootandorder_battlenet_account VALUES (${S.member}, 'eu', '111', ${now}, ${now}), (${S.healer}, 'eu', '222', ${now}, ${now});
    UPDATE wcf1_lootandorder_character_to_user SET verification = 'battlenet' WHERE userID IN (${S.member}, ${S.healer});
    UPDATE wcf1_lootandorder_character_to_user SET isMain = 0, assignedBy = ${S.member} WHERE characterID = ${C.recruitWarrior};
    INSERT INTO wcf1_lootandorder_character_profession (characterID, professionID, name, skill, maxSkill, isPrimary, time) VALUES (${C.memberHunter}, 164, 'Schmiedekunst', 120, 150, 1, ${now});
    INSERT INTO wcf1_lootandorder_character_recipe (characterID, recipeID, professionID, time) VALUES (${C.memberHunter}, 990001, 164, ${now});
    INSERT INTO wcf1_lootandorder_character_level_up (characterID, oldLevel, newLevel, time) VALUES (${C.memberHunter}, 57, 58, ${now});
    REPLACE INTO wcf1_lootandorder_character_armory (characterID, data, lastFetch, lastAttempt, status) VALUES (${C.memberHunter}, '{"version":0,"probe":"Armory"}', ${now}, ${now}, 'ok');
    ${application(9001, S.member, 'pruefsumme1', 'review', 'Bewerbereins')}
    ${application(9002, 'NULL', hash('111'), 'rejected', 'Bewerbergast')}
    ${application(9003, S.recruit, 'pruefsumme3', 'new', 'Bewerberdrei')}
    ${application(9004, 'NULL', 'pruefsumme4', 'new', 'Bewerberfremd')}
    INSERT INTO wcf1_lootandorder_application_message (applicationID, fromApplicant, userID, username, message, time) VALUES
      (9001, 1, ${S.member}, '', 'Nachricht des Bewerbers', ${now}), (9001, 0, ${S.admin}, 'TestAdmin', 'Antwort der Gilde', ${now + 1}), (9004, 0, ${S.member}, 'RaidMember', 'Antwort als Offizier', ${now});
    INSERT INTO wcf1_lootandorder_application_log (applicationID, action, userID, username, time) VALUES (9004, 'review', ${S.member}, 'RaidMember', ${now});
    INSERT INTO wcf1_lootandorder_application_deletion (applicationID, status, userID, username, time) VALUES (8000, 'new', ${S.member}, 'RaidMember', ${now});
    INSERT INTO wcf1_comment (objectTypeID, objectID, time, userID, username, message) SELECT objectTypeID, 9001, ${now}, ${S.admin}, 'TestAdmin', 'INTERNER KOMMENTAR' FROM wcf1_object_type WHERE objectType = 'de.pf90.lootandorder.application.comment';
    INSERT INTO wcf1_comment (objectTypeID, objectID, time, userID, username, message) SELECT objectTypeID, 9004, ${now}, ${S.member}, 'RaidMember', 'Kommentar als Offizier' FROM wcf1_object_type WHERE objectType = 'de.pf90.lootandorder.application.comment';
    INSERT IGNORE INTO wcf1_lootandorder_raid_category (categoryID, raidID) VALUES (${S.raidCategory}, 1);
    INSERT INTO wcf1_lootandorder_raid_signup (eventDateID, userID, characterID, specializationID, role, tankMark, decision, isOverride, time) VALUES
      (${S.raidDate}, ${S.member}, ${C.memberHunter}, 163, 'damage', '', 'maybe', 0, ${now}), (${S.hiddenDate}, ${S.member}, ${C.memberHunter}, 163, 'damage', '', 'yes', 1, ${now});
    INSERT INTO wcf1_lootandorder_raid_date (eventDateID, leaderUserID, setByUserID, time) VALUES (${S.hiddenDate}, ${S.member}, ${S.member}, ${now});
    DELETE FROM wcf1_registry WHERE field = 'guildMemberGroup';`);
}

async function exportOf(context, userID) {
  const response = await context.request.get(`${BASE}/acp/index.php?user-export-gdpr/&id=${userID}`);
  if (response.status() !== 200) throw new Error(`export: HTTP ${response.status()}`);
  const body = await response.text();
  const data = JSON.parse(body);
  return { body, roster: data['de.pf90.lootandorder.roster'], applications: data['de.pf90.lootandorder.applications'], raids: data['de.pf90.lootandorder.raids'], core: data['com.woltlab.wcf'] };
}

// Auswahl wie über die Kontrollkästchen der Benutzerliste, danach das echte Formular
async function merge(page, userIDs, destination) {
  sql(`DELETE FROM wcf1_clipboard_item WHERE userID = ${S.admin};` + userIDs.map((id) => `INSERT INTO wcf1_clipboard_item (objectTypeID, userID, objectID)
    SELECT objectTypeID, ${S.admin}, ${id} FROM wcf1_object_type WHERE objectType = 'com.woltlab.wcf.user' AND definitionID = (SELECT definitionID FROM wcf1_object_type_definition WHERE definitionName = 'com.woltlab.wcf.clipboardItem');`).join(''));
  await page.goto(`${BASE}/acp/index.php?user-merge/`);
  // Das Skript des Core trägt den CSRF-Wert erst nach dem Laden ein; ein früherer Klick wird abgewiesen
  await page.waitForFunction(() => document.querySelector('.formSubmit input[name=t]').value !== 'NOT_MODIFIED');
  await page.selectOption('#destinationUserID', String(destination));
  const [response] = await Promise.all([page.waitForNavigation(), page.click('.formSubmit input[type=submit]')]);
  return response.status();
}
const owners = () => sql(`SELECT characterID, userID, verification, isMain, IFNULL(assignedBy, 0), IFNULL(specializationID, 0) FROM wcf1_lootandorder_character_to_user WHERE characterID NOT IN (${C.adminWarrior}, ${C.adminPriest}) ORDER BY characterID`);
const signups = () => sql(`SELECT eventDateID, userID, characterID, decision FROM wcf1_lootandorder_raid_signup ORDER BY eventDateID, userID`);
const users = (ids) => sql(`SELECT COUNT(*) FROM wcf1_user WHERE userID IN (${ids.join(',')})`);

(async () => {
  seed();
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const context = await browser.newContext({ locale: 'de-DE' });
  const page = await context.newPage();
  await acpLogin(page, BASE);

  // Export
  const e = await exportOf(context, S.member);
  check('Export: Battle.net-Konto', e.roster.battleNetAccount?.accountID, '111');
  check('Export: beide Charaktere, Main zuerst', e.roster.characters.map((c) => c.name), ['Testjaeger', 'Testmagier']);
  const [hunter] = e.roster.characters;
  check('Export: Klasse, Stufe und Auswahl', [hunter.class !== '', hunter.level, hunter.assignment.isMain, hunter.assignment.role, hunter.assignment.specialization !== ''], [true, 58, true, 'damage', true]);
  check('Export: Berufe, Rezepte, Aufstiege, Armory', [hunter.professions[0]?.name, hunter.recipes[0]?.recipeID, hunter.levelUps[0]?.newLevel, hunter.armory?.probe], ['Schmiedekunst', 990001, 58, 'Armory']);
  check('Export: Bewerbung des Kontos und die mit demselben Battle.net-Konto', e.applications.applications.map((a) => a.applicationID), [9001, 9002]);
  const [application] = e.applications.applications;
  check('Export: Angaben der Bewerbung', [application.motivation, application.experience, application.roles, application.playDays], ['Motivation 9001', 'Erfahrung 9001', ['damage'], ['mon', 'wed']]);
  check('Export: Nachrichten beider Seiten', application.messages.map((m) => `${m.from}: ${m.message}`), ['applicant: Nachricht des Bewerbers', 'guild: Antwort der Gilde']);
  check('Export: Raid-Anmeldungen', e.raids.signups.map((r) => [r.raid !== '', r.character, r.decision, r.byRaidLeadership, r.endTime > 0]), [[true, 'Testjaeger', 'maybe', false, true], [true, 'Testjaeger', 'yes', true, true]]);
  check('Export: Raidleitung', e.raids.raidLeader.map((r) => r.eventDateID), [S.hiddenDate]);
  check('Export: keine internen Kommentare', e.body.includes('INTERNER KOMMENTAR'), false);
  check('Export: keine Namen anderer, keine Prüfsummen, kein Link', ['TestAdmin', 'pruefsumme', 'geheimerlink', hash('111')].filter((t) => e.body.includes(t)), []);
  check('Export: keine fremde Bewerbung', e.body.includes('Bewerberfremd'), false);
  check('Export: Angaben des Core unverändert dabei', e.core.user.username, 'RaidMember');
  const empty = await exportOf(context, S.admin);
  check('Export: ohne Bewerbung und Battle.net leer, nicht fehlend', [empty.roster.battleNetAccount, empty.applications], [null, { applications: [], reapplyTime: 0 }]);

  // Fehler in einem der Pakete: Der Core löscht dann kein Konto
  sql('RENAME TABLE wcf1_lootandorder_raid_date TO wcf1_lootandorder_raid_date_x');
  const status = await merge(page, [S.member, S.recruit], S.recruit);
  sql('RENAME TABLE wcf1_lootandorder_raid_date_x TO wcf1_lootandorder_raid_date');
  check('Zusammenführen mit Fehler: abgebrochen, beide Konten noch da', [status >= 500, users([S.member, S.recruit])], [true, '2']);

  // 1. RaidMember → RaidRecruit (Ziel ohne Battle.net und ohne Main); zugleich die Wiederholung nach dem Fehler
  check('Zusammenführen 1: HTTP 200, altes Konto gelöscht', [await merge(page, [S.member, S.recruit], S.recruit), users([S.member])], [200, '0']);
  check('1: Battle.net-Konto übernommen', sql(`SELECT accountID FROM wcf1_lootandorder_battlenet_account WHERE userID = ${S.recruit}`), '111');
  check('1: Charaktere mit Main, Nachweis und Auswahl übernommen', owners(), [
    `${C.healerDruid} ${S.healer} battlenet 1 0 573`, `${C.memberHunter} ${S.recruit} battlenet 1 0 163`,
    `${C.memberMage} ${S.recruit} battlenet 0 0 8`, `${C.recruitWarrior} ${S.recruit} officer 0 ${S.recruit} 26`].join(', '));
  check('1: gleicher Raid: Anmeldung des Zielkontos bleibt, andere übernommen', signups(), [
    `${S.raidDate} ${S.healer} ${C.healerDruid} yes`, `${S.raidDate} ${S.recruit} ${C.recruitWarrior} yes`, `${S.hiddenDate} ${S.recruit} ${C.memberHunter} yes`].join(', '));
  check('1: Raidleitung übernommen', sql(`SELECT leaderUserID, setByUserID FROM wcf1_lootandorder_raid_date WHERE eventDateID = ${S.hiddenDate}`), `${S.recruit} ${S.recruit}`);
  check('1: beide Bewerbungen beim Zielkonto', sql('SELECT applicationID, userID FROM wcf1_lootandorder_application WHERE userID IS NOT NULL ORDER BY applicationID'), `9001 ${S.recruit}, 9003 ${S.recruit}`);
  check('1: Nachrichten: Name nur bei der Gilde', sql(`SELECT applicationID, username FROM wcf1_lootandorder_application_message WHERE userID = ${S.recruit} ORDER BY messageID`), '9001 , 9004 RaidRecruit');
  check('1: Protokoll und Löschvermerk', [sql(`SELECT username FROM wcf1_lootandorder_application_log WHERE applicationID = 9004 AND userID = ${S.recruit}`), sql(`SELECT username FROM wcf1_lootandorder_application_deletion WHERE userID = ${S.recruit}`)], ['RaidRecruit', 'RaidRecruit']);
  check('1: interner Kommentar übernommen (Core)', sql(`SELECT userID FROM wcf1_comment WHERE message = 'Kommentar als Offizier'`), String(S.recruit));
  check('1: Gildengruppe danach abgeglichen', sql(`SELECT COUNT(*) FROM wcf1_registry WHERE field = 'guildMemberGroup'`), '1');

  // 2. RaidRecruit → RaidHealer (beide mit Battle.net-Konto)
  check('Zusammenführen 2: HTTP 200, altes Konto gelöscht', [await merge(page, [S.recruit, S.healer], S.healer), users([S.recruit])], [200, '0']);
  check('2: Battle.net-Konto des Zielkontos bleibt', sql(`SELECT userID, accountID FROM wcf1_lootandorder_battlenet_account`), `${S.healer} 222`);
  check('2: alle Charaktere beim Zielkonto', owners(), [
    `${C.healerDruid} ${S.healer} battlenet 1 0 573`, `${C.memberHunter} ${S.healer} officer 0 ${S.admin} 163`,
    `${C.memberMage} ${S.healer} battlenet 0 0 8`, `${C.recruitWarrior} ${S.healer} officer 0 ${S.healer} 26`].join(', '));
  check('2: Raid-Anmeldungen', signups(), `${S.raidDate} ${S.healer} ${C.healerDruid} yes, ${S.hiddenDate} ${S.healer} ${C.memberHunter} yes`);
  check('2: Export des Zielkontos enthält alles', await exportOf(context, S.healer).then((x) => [x.roster.characters.length, x.applications.applications.length, x.raids.signups.length]), [4, 2, 2]);

  const logs = fs.readdirSync(`${WSC}/log`).filter((f) => /^\d{4}-/.test(f)).map((f) => fs.readFileSync(`${WSC}/log/${f}`, 'utf8')).join('\n');
  // cURL: Cronjobs des Core; die Instanz hat keinen Zugang nach außen
  const messages = [...logs.matchAll(/^Message: (.*)$/gm)].map((m) => m[1]).filter((m) => !m.includes('lootandorder_raid_date') && !m.startsWith('cURL error'));
  check('Protokoll: nur der absichtliche Fehler', messages, []);
  await browser.close();
  console.log(`privacy-local: ${ok} ok, ${failed.length} failed${failed.length ? ': ' + failed.join('; ') : ''}`);
  process.exit(failed.length ? 1 : 0);
})().catch((error) => { console.error(error); process.exit(1); });
