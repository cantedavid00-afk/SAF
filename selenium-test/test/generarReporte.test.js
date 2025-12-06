// test/generarReporte.test.js
const { Builder, By, until, Key } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs');

let options = new chrome.Options();
// options.addArguments('--headless');

async function testCase_GenerarReporte() {
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();

    const screenshotDir = './screenshots/';
    const testName = 'CPS-GenerarReporte-04';

    try {
        console.log(`Ejecutando ${testName}: Verificar generación de reporte`);

        //
        // 1) LOGIN CORRECTO
        //
        await driver.get('http://localhost/SFA/php/index.php');
        await driver.wait(until.elementLocated(By.name('correo')), 8000);

        await driver.findElement(By.name('correo')).sendKeys('jonatanparedes130@gmail.com');
        await driver.findElement(By.name('contrasena')).sendKeys('1234');
        await driver.findElement(By.css('button.btn-login')).click();

        await driver.wait(until.urlContains('/dashboard.php'), 10000);
        console.log("✔ Login exitoso");

        //
        // 2) Ir a reportes
        //
        await driver.get('http://localhost/SFA/php/reportes.php');
        await driver.wait(until.elementLocated(By.css('.main-content')), 10000);

        await takeScreenshot(driver, `${screenshotDir}${testName}_before_filters.png`);

        //
        // 3) Llenar fechas del formulario
        //
        let inicio = await driver.findElement(By.name('inicio'));
        let fin = await driver.findElement(By.name('fin'));

        await inicio.clear();
        await inicio.sendKeys("18-11-2025");

        await fin.clear();
        await fin.sendKeys("20-11-2025");

        await takeScreenshot(driver, `${screenshotDir}${testName}_after_filters.png`);

        //
        // 4) Hacer clic en "Generar Reporte"
        //
        const btnGenerar = await driver.wait(
            until.elementLocated(By.css("button[name='generar_horas']")),
            8000
        );
        await driver.wait(until.elementIsEnabled(btnGenerar), 8000);
        await btnGenerar.click();

        //
        // 5) Esperar los resultados o mensaje vacío
        //
        await driver.sleep(1000); 

        let hayTabla = false;

        try {
            await driver.wait(
                until.elementLocated(By.css(".data-table tbody tr")),
                5000
            );
            hayTabla = true;
        } catch (err) {
            hayTabla = false;
        }

        if (hayTabla) {
            console.log("✔ Tabla generada");
            await takeScreenshot(driver, `${screenshotDir}${testName}_report_generated.png`);
        } else {
            console.log("⚠ No hubo registros (esto también es válido)");
            await takeScreenshot(driver, `${screenshotDir}${testName}_empty_results.png`);
        }

        console.log("✓ Prueba completada");

    } catch (err) {
        console.error(`${testName}: ERROR - ${err.message}`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_error.png`);
        throw err;
    } finally {
        await driver.quit();
    }
}

async function takeScreenshot(driver, filePath) {
    try {
        const image = await driver.takeScreenshot();
        fs.writeFileSync(filePath, image, 'base64');
        console.log(`Captura guardada en: ${filePath}`);
    } catch (err) {
        console.log("No se pudo tomar la captura (ventana ya cerrada)");
    }
}

testCase_GenerarReporte()
    .then(() => console.log("Prueba finalizada"))
    .catch(err => console.log("Prueba fallida:", err));

module.exports = testCase_GenerarReporte;
