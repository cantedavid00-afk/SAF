// test/iniciarSesion.test.js
const { Builder, By, until, Key } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs'); // Para guardar capturas

// Opciones para Chrome (opcional)
let options = new chrome.Options();
// options.addArguments('--headless'); // Descomentar para modo headless

async function testCase_IniciarSesion() {
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();

    const screenshotDir = './screenshots/';
    const testName = 'CPS-IniciarSesion-01';

    try {
        console.log(`Ejecutando ${testName}: Verificar login exitoso de un administrador`);

        // 1. Abrir el navegador y navegar a la página de inicio de sesión
        await driver.get('http://localhost/SFA/php/index.php'); 
        await driver.wait(until.elementLocated(By.tagName('body')), 5000); 
        // Tomar captura antes de ingresar credenciales
        await takeScreenshot(driver, `${screenshotDir}${testName}_before_login.png`);

        // 2. Encontrar el campo de "Correo Electrónico" y escribir un correo de administrador válido
        await driver.findElement(By.name('correo')).sendKeys('jonatanparedes130@gmail.com'); 

        // 3. Encontrar el campo de "Contraseña" y escribir la contraseña correspondiente
        await driver.findElement(By.name('contrasena')).sendKeys('1234'); 

        // Tomar captura después de ingresar credenciales
        await takeScreenshot(driver, `${screenshotDir}${testName}_after_credentials.png`);

        // 4. Encontrar y hacer clic en el botón "Iniciar Sesión"
        await driver.findElement(By.css('button.btn-login')).click(); 

        // 5. Esperar la redirección al panel principal 
        await driver.wait(until.urlContains('/dashboard.php'), 10000); 


        console.log(`${testName}: Inicio de sesión exitoso verificado.`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_login_success.png`); // Captura final de éxito

    } catch (error) {
        console.error(`${testName}: Error - ${error.message}`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_error.png`); 
        throw error; // Relanza el error para que el test runner lo marque como fallido
    } finally {
        await driver.quit();
    }
}

// Función auxiliar para tomar capturas de pantalla
async function takeScreenshot(driver, filePath) {
    const screenshot = await driver.takeScreenshot();
    fs.writeFileSync(filePath, screenshot, 'base64');
    console.log(`Captura guardada en: ${filePath}`);
}

// Ejecutar el caso de prueba
testCase_IniciarSesion()
    .then(() => console.log('Prueba de Iniciar Sesión finalizada'))
    .catch((err) => console.error('Prueba de Iniciar Sesión fallida:', err));

module.exports = testCase_IniciarSesion; // Opcional, si deseas importar la función en otro lugar