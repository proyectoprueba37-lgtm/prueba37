# Finanzas Personales Pro

Aplicación web PHP + MySQL para gestión financiera personal con dashboard, autenticación, módulos CRUD, reportes y configuración.

## Requisitos

- PHP 8.1 o superior con `PDO MySQL` habilitado.
- MySQL 8 o MariaDB compatible.
- Servidor Apache o Nginx con soporte para PHP.

## Instalación

1. Copia el proyecto al directorio público del servidor.
2. Importa el script [sql/schema.sql](sql/schema.sql) en MySQL.
3. Configura las credenciales de base de datos en variables de entorno o en `includes/config.php`.
4. Abre `install.php` en el navegador.
5. Crea el usuario administrador inicial.
6. Inicia sesión desde `index.php`.

## Datos iniciales

- Banco precargados: BCP, BBVA, Interbank, Scotiabank, Caja Huancayo y Otros.
- El módulo de recuperación de contraseña requiere usuario y correo registrados.

## Exportación

- Excel: `export_excel.php`
- PDF: `export_pdf.php`

## Estructura principal

- `dashboard.php`: panel principal.
- `ingresos.php`: registro y gestión de ingresos.
- `gastos.php`: registro y gestión de gastos.
- `ahorros.php`: ahorros por banco y cuenta.
- `deudas.php`: control de deudas y pagos.
- `prestamos.php`: préstamos brindados y pagos recibidos.
- `configuracion.php`: perfil, foto, moneda y contraseña.
