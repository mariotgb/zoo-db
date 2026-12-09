// Скриншоты экранных форм для пояснительной записки
const puppeteer = require('puppeteer-core');
const path = require('path');
const OUT = process.argv[2];
const B = 'http://localhost:8080/';

async function login(browser, user) {
  const ctx = await browser.createBrowserContext();
  const page = await ctx.newPage();
  await page.setViewport({ width: 1366, height: 768, deviceScaleFactor: 1.5 });
  await page.goto(B + 'login.php');
  await page.type('input[name=login]', user);
  await page.type('input[name=password]', '123456');
  await Promise.all([page.waitForNavigation(), page.click('button')]);
  return page;
}

async function shot(page, url, name, full = true) {
  if (url) await page.goto(B + url, { waitUntil: 'networkidle0' });
  await new Promise(r => setTimeout(r, 1200));   // ждём, пока закончится анимация появления
  await page.screenshot({ path: path.join(OUT, name + '.png'), fullPage: full });
  console.log(name);
}

(async () => {
  const browser = await puppeteer.launch({
    executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    headless: true,
  });

  // экран входа
  {
    const ctx = await browser.createBrowserContext();
    const p = await ctx.newPage();
    await p.setViewport({ width: 1366, height: 700, deviceScaleFactor: 1.5 });
    await shot(p, 'login.php', '01_login', false);
  }

  // страницы для посетителей (без входа)
  {
    const ctx = await browser.createBrowserContext();
    const p = await ctx.newPage();
    await p.setViewport({ width: 1366, height: 768, deviceScaleFactor: 1.5 });
    await shot(p, 'zoo.php', '22_public_zoo');
    await shot(p, 'zoo_animal.php?id=1', '23_public_animal');
  }

  const a = await login(browser, 'admin');
  await shot(a, 'index.php', '02_index_admin');
  await shot(a, 'animals.php', '03_animals');
  await shot(a, 'animals.php?species_id=1&sort=arrival&dir=desc', '03b_animals_filter');
  await shot(a, 'animal_view.php?id=2', '04_animal_view');
  await shot(a, 'animal_form.php', '05_animal_form');
  // ошибка: тигра в аквариум
  await a.type('input[name=name]', 'Буран');
  await a.select('select[name=species_id]', '1');
  await a.click('#sexM');
  await a.select('select[name=enclosure_id]', '10');
  await Promise.all([a.waitForNavigation(), a.click('form.card button')]);
  await shot(a, null, '06_animal_form_error');
  await shot(a, 'species.php', '07_species');
  await shot(a, 'enclosures.php', '08_enclosures');
  await shot(a, 'movements.php', '09_movements');
  await shot(a, 'move_form.php?animal_id=18', '10_move_form');
  await shot(a, 'exams.php', '11_exams');
  await shot(a, 'employees.php', '12_employees');
  await shot(a, 'employee_form.php?id=3', '12b_employee_form');
  await shot(a, 'reports.php?report=placement', '13_report_placement');
  await shot(a, 'reports.php?report=movements&date_from=2024-01-01&date_to=2026-12-31', '14_report_movements');
  await shot(a, 'reports.php?report=schedule', '15_report_schedule');
  await shot(a, 'reports.php?report=summary', '16_report_summary');
  await shot(a, 'log.php', '17_log');

  const k = await login(browser, 'keeper1');
  await shot(k, 'index.php', '18_index_keeper');
  await shot(k, 'enclosure_form.php?id=1', '19_enclosure_form_keeper');

  const v = await login(browser, 'vet1');
  await shot(v, 'exam_form.php?animal_id=6', '20_exam_form_vet');

  const d = await login(browser, 'director');
  await shot(d, 'animal_form.php', '21_forbidden_director', false);

  await browser.close();
})();
