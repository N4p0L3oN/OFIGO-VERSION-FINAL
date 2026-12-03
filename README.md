# OFIGO — Plataforma de Servicios y Oficios bajo Demanda

**OFIGO** es una plataforma web tipo *marketplace* de servicios ("tipo Uber de oficios") diseñada para conectar de forma rápida y directa a clientes que necesitan realizar pequeñas obras, reparaciones o mantenimientos (en el hogar u otros ámbitos) con trabajadores de oficios verificados que buscan oportunidades laborales.

---

## 🛠️ Tecnologías Utilizadas

* **Frontend:** HTML5, CSS3, JavaScript
* **Backend:** PHP / Node.js & Express *(ajustar según la carpeta raíz del proyecto en `htdocs`)*
* **Base de Datos:** MySQL / MariaDB
* **Servidor Local / Entorno de Despliegue:** XAMPP (Apache + MySQL)

---

## 🚀 Instalación y Ejecución Local (Paso a Paso)

Sigue estas instrucciones para desplegar y ejecutar el sistema en un entorno local:

### 1. Requisitos previos
* Tener instalado **[XAMPP](https://www.apachefriends.org/)** en el equipo.

### 2. Descarga y ubicación del proyecto
1. Descarga el repositorio desde GitHub en formato `.zip` (botón **Code > Download ZIP**) o clónalo mediante Git.
2. Descomprime la carpeta del proyecto.
3. Copia la carpeta descomprimida dentro del directorio `htdocs` de tu instalación de XAMPP (por defecto en Windows: `C:\xampp\htdocs\`).

### 3. Configuración del servidor y base de datos
1. Abre el **Panel de Control de XAMPP**.
2. Inicia los módulos de **Apache** y **MySQL** haciendo clic en sus respectivos botones **Start**.
3. Abre tu navegador e ingresa a `http://localhost/phpmyadmin` para importar el archivo `.sql` de la base de datos incluido en el repositorio (si aún no está creada).

### 4. Acceso al sistema
1. Abre tu navegador web.
2. Ingresa a `http://localhost/<nombre-de-la-carpeta-del-proyecto>` (o directamente a `http://localhost/` si los archivos están en la raíz de `htdocs`).
