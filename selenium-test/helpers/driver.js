// helpers/driver.js
const { Builder } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');

function buildDriver({ headless = false } = {}) {
  const options = new chrome.Options();
  // Opciones comunes
  options.addArguments('--no-sandbox');
  options.addArguments('--disable-dev-shm-usage');
  options.addArguments('--disable-gpu');
  if (headless) options.addArguments('--headless=new'); // headless
  // paths o capacidades adicionales si las necesitas
  const driver = new Builder()
    .forBrowser('chrome')
    .setChromeOptions(options)
    .build();
  return driver;
}

module.exports = { buildDriver };