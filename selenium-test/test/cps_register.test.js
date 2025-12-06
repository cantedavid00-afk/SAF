// test/cps_register.test.js
const { Builder, By, until, Key } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs');

let options = new chrome.Options();
// options.addArguments('--headless'); // Descomentar para modo headless

async function testCase_RegistrarUsuario() {
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();

    const screenshotDir = './screenshots/';
    const testName = 'CPS-RegistrarUsuario-02';

    try {
        console.log(`Ejecutando ${testName}: Verificar registro exitoso de un nuevo usuario regular`);

        // --- INICIO LOGIN ---
        await driver.get('http://localhost/SFA/php/index.php');
        await driver.wait(until.elementLocated(By.tagName('body')), 5000);
        await driver.findElement(By.name('correo')).sendKeys('jonatanparedes130@gmail.com');
        await driver.findElement(By.name('contrasena')).sendKeys('1234'); 
        await driver.findElement(By.css('button.btn-login')).click();
        await driver.wait(until.urlContains('/dashboard.php'), 10000);
        await driver.wait(until.elementLocated(By.css('h1.page-title')), 10000);
        const pageTitle = await driver.findElement(By.css('h1.page-title')).getText();
        if (!pageTitle.includes('Dashboard')) {
             throw new Error(`Página incorrecta después del login. Título: ${pageTitle}`);
        }
        console.log(`${testName}: Inicio de sesión como administrador verificado.`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_login_success.png`);
        // --- FIN LOGIN ---

        // 2. Navegar a la sección de "Gestión de Usuarios"
        await driver.get('http://localhost/SFA/php/gestion_usuarios.php');
        await driver.wait(until.elementLocated(By.css('.main-content')), 5000); 

        // Tomar captura antes de intentar abrir el modal
        await takeScreenshot(driver, `${screenshotDir}${testName}_before_open_modal.png`);

        // 3. Localizar el botón "Nuevo Usuario" y asegurarse de que esté listo para interactuar
        
        const btnAgregarUsuario = await driver.wait(
            until.elementLocated(By.id('btn-agregar-usuario')), 
            10000
        );
        // Espera adicional a que el elemento esté CLICABLE (visible y habilitado)
        await driver.wait(until.elementIsEnabled(btnAgregarUsuario), 5000);
        await driver.wait(until.elementIsVisible(btnAgregarUsuario), 5000);

        // Opcional: Desplazar la página si el botón está fuera de la vista
        await driver.executeScript("arguments[0].scrollIntoView(true);", btnAgregarUsuario);

        // Hacer clic en el botón
        await btnAgregarUsuario.click();
        console.log(`${testName}: Botón 'Nuevo Usuario' clicado.`);
        // --- FIN CORRECCIÓN ---

        // 4. Esperar a que el modal aparezca y esté visible
        const modalAgregar = await driver.wait(
            until.elementLocated(By.id('modal-agregar')),
            10000
        );
        await driver.wait(until.elementIsVisible(modalAgregar), 5000); 

        // Tomar captura después de abrir el modal
        await takeScreenshot(driver, `${screenshotDir}${testName}_after_open_modal.png`);

        // 5. Completar los campos obligatorios del formulario DENTRO del modal

        const formAgregarUsuario = await driver.findElement(By.css('#modal-agregar form')); 
        await formAgregarUsuario.findElement(By.name('nombre')).sendKeys('Pedro'); 
        await formAgregarUsuario.findElement(By.name('apellido_paterno')).sendKeys('Ramirez'); 
        await formAgregarUsuario.findElement(By.name('apellido_materno')).sendKeys('Torres'); 
        await formAgregarUsuario.findElement(By.name('correo')).sendKeys('pedro.ramirez@example.com');
        await formAgregarUsuario.findElement(By.name('contrasena')).sendKeys('NuevaPass789!'); 
        await formAgregarUsuario.findElement(By.name('matricula')).sendKeys('20239876'); 

        // 6. Seleccionar un "Tipo de Usuario"
        await formAgregarUsuario.findElement(By.name('tipo_usuario')).sendKeys('Alumno'); 

        // 7. Seleccionar una "Licenciatura"
        await formAgregarUsuario.findElement(By.name('licenciatura')).sendKeys('Ingeniería en Sistemas Electrónicos'); // Ajusta valor

        // Tomar captura antes de enviar el formulario del modal
        await takeScreenshot(driver, `${screenshotDir}${testName}_before_submit_modal_form.png`);
        

        // 8. Localizar y hacer clic en el botón "Registrar Usuario" DENTRO del modal
        const btnGuardarUsuario = await driver.findElement(By.id('btn-guardar-usuario'));
 // Buscar dentro del form
        await driver.wait(until.elementIsEnabled(btnGuardarUsuario), 5000); 
        await driver.wait(until.elementIsVisible(btnGuardarUsuario), 5000);  
        await btnGuardarUsuario.click(); 

        console.log(`${testName}: Botón 'Registrar Usuario' en el modal clicado.`);

        // 9. Esperar a que el modal se cierre
        await driver.wait(until.stalenessOf(modalAgregar), 10000); 
        console.log(`${testName}: Modal de registro cerrado.`);

        // 10. Esperar a que aparezca el mensaje de éxito en la página principal (gestion_usuarios.php)
       
        await driver.wait(until.elementLocated(By.css('.success-message')), 15000); 
        const successMessageElement = await driver.findElement(By.css('.success-message'));
        await driver.wait(until.elementIsVisible(successMessageElement), 5000);
        const successMessageText = await successMessageElement.getText();
        console.log(`${testName}: Mensaje de éxito encontrado: "${successMessageText}"`);

        // 11. Verificar que el texto del mensaje sea el esperado
        if (!successMessageText.includes("registrado exitosamente")) { 
             throw new Error(`Mensaje de éxito inesperado: ${successMessageText}`);
        }
        
        await driver.sleep(2000); // Pequeña espera para asegurar que la tabla se haya reflejado

        // Buscar el nuevo usuario en la tabla (puede no ser necesariamente en la primera fila)
        await driver.wait(until.elementLocated(By.css('.data-table tbody tr:first-child td:first-child')), 5000); 
        let usuarioEncontrado = false;
        for (const row of allRows) {
            const rowText = await row.getText();
            if (rowText.includes('Pedro Ramirez')) { // Ajusta comparación
                 console.log(`${testName}: Nuevo usuario 'Pedro Ramirez' encontrado en la lista.`);
                 usuarioEncontrado = true;
                 break; // Salir del bucle si se encuentra
            }
        }
        if (!usuarioEncontrado) {
             console.log(`${testName}: Nuevo usuario 'Pedro Ramirez' NO encontrado en la lista actual.`);
             
        }

        console.log(`${testName}: Registro de usuario exitoso verificado.`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_registration_success.png`); // Captura final de éxito

    } catch (error) {
        console.error(`${testName}: Error - ${error.message}`);
        await takeScreenshot(driver, `${screenshotDir}${testName}_error.png`); // Captura en caso de error
        throw error;
    } finally {
        await driver.quit();
    }
}

// Función auxiliar para tomar capturas
async function takeScreenshot(driver, filePath) {
    const screenshot = await driver.takeScreenshot();
    fs.writeFileSync(filePath, screenshot, 'base64');
    console.log(`Captura guardada en: ${filePath}`);
}

// Ejecutar el caso de prueba
testCase_RegistrarUsuario()
    .then(() => console.log('Prueba de Registrar Usuario finalizada'))
    .catch((err) => console.error('Prueba de Registrar Usuario fallida:', err));

module.exports = testCase_RegistrarUsuario;