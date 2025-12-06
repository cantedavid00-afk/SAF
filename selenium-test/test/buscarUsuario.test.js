// test/buscarUsuario.test.js
const { Builder, By, until, Key } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs');

let options = new chrome.Options();
// options.addArguments('--headless');

async function testCase_BuscarUsuario() {
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();

    const screenshotDir = './screenshots/';
    const testName = 'CPS-BuscarUsuario-05';

    try {
        console.log(`Ejecutando ${testName}: Verificar búsqueda de usuarios`);

        // ========== LOGIN ==========
        await driver.get('http://localhost/SFA/php/index.php');
        await driver.wait(until.elementLocated(By.tagName('body')), 8000);

        await driver.findElement(By.name('correo'))
            .sendKeys('jonatanparedes130@gmail.com');
        await driver.findElement(By.name('contrasena'))
            .sendKeys('1234');

        await driver.findElement(By.css('button.btn-login')).click();

        await driver.wait(until.urlContains('/dashboard.php'), 15000);
        await driver.wait(until.elementLocated(By.css('h1.page-title')), 8000);

        console.log(`${testName}: Login correcto`);

        // ========== IR A GESTION DE USUARIOS ==========
        await driver.get('http://localhost/SFA/php/gestion_usuarios.php');
        await driver.wait(until.elementLocated(By.css('.main-content')), 8000);

        await takeScreenshot(driver, `${screenshotDir}${testName}_before_search.png`);

        // ========== BUSCAR ==========
        const searchInput = await driver.findElement(By.name('busqueda'));

        await searchInput.clear();
        await searchInput.sendKeys('Ramirez');

        await takeScreenshot(driver, `${screenshotDir}${testName}_after_typing.png`);

        // Enviar el formulario con ENTER
        await searchInput.sendKeys(Key.ENTER);

        // Esperar la recarga
        await driver.wait(until.elementLocated(By.css('.data-table tbody')), 15000);

        // ========== LEER FILAS ==========
        const filas = await driver.findElements(By.css('.data-table tbody tr'));

        if (filas.length === 0) {
            throw new Error("La búsqueda no devolvió filas en la tabla.");
        }

        let encontrado = false;

        for (const fila of filas) {
            const textoFila = await fila.getText();
            if (textoFila.includes('Ramirez')) {
                encontrado = true;
                console.log(`${testName}: Usuario encontrado en la tabla:`, textoFila);
                break;
            }
        }

        if (!encontrado) {
            throw new Error(`El término 'Ramirez' NO fue encontrado en ninguna fila.`);
        }

        console.log(`${testName}: Búsqueda verificada correctamente.`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_search_results.png`);

    } catch (error) {
        console.error(`${testName}: Error - ${error.message}`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_error.png`);
        throw error;
    } finally {
        await driver.quit();
    }
}

async function takeScreenshot(driver, filePath) {
    const screenshot = await driver.takeScreenshot();
    fs.writeFileSync(filePath, screenshot, 'base64');
    console.log(`Captura guardada en: ${filePath}`);
}

testCase_BuscarUsuario()
    .then(() => console.log("Prueba finalizada"))
    .catch((err) => console.error("Prueba fallida:", err));

module.exports = testCase_BuscarUsuario;
