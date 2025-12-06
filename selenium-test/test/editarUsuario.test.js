// test/editarUsuario.test.js
const { Builder, By, until } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs');

let options = new chrome.Options();

async function testCase_EditarUsuario() {
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();

    const screenshotDir = './screenshots/';
    const testName = 'CPS-EditarUsuario-03';

    try {
        console.log(`Ejecutando ${testName}`);

        // LOGIN
        await driver.get('http://localhost/SFA/php/index.php');
        await driver.findElement(By.name('correo')).sendKeys('jonatanparedes130@gmail.com');
        await driver.findElement(By.name('contrasena')).sendKeys('1234');
        await driver.findElement(By.css('button.btn-login')).click();
        await driver.wait(until.urlContains('/dashboard.php'), 10000);

        console.log(`${testName}: Login correcto`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_login_success.png`);

        // ABRIR GESTIÓN
        await driver.get('http://localhost/SFA/php/gestion_usuarios.php');
        await driver.wait(until.elementLocated(By.css('.data-table')), 10000);

        await takeScreenshot(driver, `${screenshotDir}${testName}_before_edit.png`);

        // --- NUEVO MÉTODO ROBUSTO ---
        // Tomar la PRIMERA FILA de la tabla
        const filaUsuario = await driver.wait(
            until.elementLocated(By.css(".data-table tbody tr")),
            15000
        );

        console.log(`${testName}: Fila encontrada correctamente`);

        // BOTÓN EDITAR dentro de esa fila
        const botonEditar = await filaUsuario.findElement(By.css(".edit-btn"));
        await botonEditar.click();

        console.log(`${testName}: Botón EDITAR clicado`);

        // MODAL
        const modalEditar = await driver.wait(
            until.elementLocated(By.id("modal-editar")),
            10000
        );
        await driver.wait(until.elementIsVisible(modalEditar), 5000);

        await takeScreenshot(driver, `${screenshotDir}${testName}_after_open_edit_modal.png`);

        // EDITAR CAMPOS
        await driver.findElement(By.id('edit_nombre')).clear();
        await driver.findElement(By.id('edit_nombre')).sendKeys('Carlos');

        await driver.findElement(By.id('edit_apellido_paterno')).clear();
        await driver.findElement(By.id('edit_apellido_paterno')).sendKeys('Mendoza');

        await driver.findElement(By.id('edit_correo')).clear();
        await driver.findElement(By.id('edit_correo')).sendKeys('carlos.mendoza@example.com');

        await driver.findElement(By.id('edit_tipo_usuario')).sendKeys('Docente');
        await driver.findElement(By.id('edit_licenciatura')).sendKeys('Ingeniería en Computación');

        await takeScreenshot(driver, `${screenshotDir}${testName}_before_submit_edit.png`);

        // GUARDAR
        await driver.findElement(By.id("btn-actualizar-usuario")).click();

        // ESPERAR QUE SE CIERRE
        await driver.wait(until.stalenessOf(modalEditar), 10000);

        // MENSAJE DE ÉXITO
        const msg = await driver.wait(
            until.elementLocated(By.css('.success-message')),
            15000
        );

        const texto = await msg.getText();
        console.log(`${testName}: Mensaje: ${texto}`);

        if (!texto.includes("actualizado")) {
            throw new Error("Mensaje de éxito incorrecto");
        }

        console.log(`${testName}: Edición exitosa`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_edit_success.png`);

    } catch (error) {
        console.error(`${testName}: Error - ${error.message}`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_error.png`);
        throw error;
    } finally {
        await driver.quit();
    }
}

// Screenshot helper
async function takeScreenshot(driver, filePath) {
    const ss = await driver.takeScreenshot();
    fs.writeFileSync(filePath, ss, 'base64');
}

testCase_EditarUsuario()
    .then(() => console.log("✔ Prueba completada"))
    .catch((err) => console.error("✘ Prueba fallida:", err));

module.exports = testCase_EditarUsuario;
