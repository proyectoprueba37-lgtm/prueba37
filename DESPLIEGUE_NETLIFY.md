# 🚀 Despliegue a Netlify - Educación Financiera

## Backend creado con éxito ✅

Se ha creado un backend **Node.js/Express** completamente compatible con Netlify.

### Estructura del proyecto:

```
educacion-financiera/
├── server.js              # Servidor principal
├── routes/
│   └── api.js            # Rutas API (login, dashboard, etc.)
├── public/
│   ├── index.html        # Página de login
│   └── dashboard.html    # Dashboard
├── package.json          # Dependencias Node.js
├── netlify.toml          # Configuración Netlify
├── .env                  # Variables de entorno
└── .gitignore           # Archivos a ignorar en Git
```

### Pasos para desplegar a Netlify:

#### 1. **Conectar repositorio a Netlify**
   - Ve a https://app.netlify.com
   - Haz clic en "New site from Git"
   - Selecciona tu repositorio GitHub
   - Netlify detectará automáticamente `netlify.toml`

#### 2. **Configurar variables de entorno en Netlify**
   - En la configuración del sitio → Environment
   - Agrega estas variables:
     ```
     DB_HOST=tu-base-datos.ejemplo.com
     DB_USER=usuario_db
     DB_PASSWORD=tu-contraseña-segura
     DB_NAME=educacion_financiera
     SESSION_SECRET=generador-secreto-muy-largo
     ```

#### 3. **Conectar base de datos remota**
   - **Opción A**: Usa un servicio como:
     - **ClearDB** (MySQL en la nube) - integración con Netlify
     - **Heroku Postgres** 
     - **AWS RDS**
     - **PlanetScale** (MySQL compatible)
   
   - **Opción B**: Usa un servicio de backend como:
     - **Firebase Realtime Database**
     - **MongoDB Atlas** (Base de datos NoSQL)

#### 4. **Commits y Push**
   ```bash
   git add .
   git commit -m "Backend Node.js para Netlify"
   git push origin PRUEBA37
   ```

#### 5. **Netlify desplegará automáticamente**
   - Netlify detectará los cambios y desplegará automáticamente
   - Tu aplicación estará en: `https://tu-sitio.netlify.app`

### ⚠️ Importante:

1. **Base de datos remota**: Necesitas una base de datos MySQL en la nube. ClearDB es la opción más fácil para Netlify.

2. **Archivo `.env` en Netlify**: No subas `.env` a GitHub (ya está en `.gitignore`). Configura las variables directamente en Netlify.

3. **Puerto**: En Netlify, el puerto se asigna automáticamente. El código usa `process.env.PORT` que Netlify proporciona.

### Ejecutar localmente:

```bash
# Instalar dependencias
npm install

# Ejecutar servidor
npm start

# El servidor estará en http://localhost:5000
```

### Credenciales de prueba:

- **Email**: NELSON  (usuario creado en seed_db.php)
- **Contraseña**: Chimbote2026**

---

**Estado**: ✅ Backend listo para Netlify  
**Próximo paso**: Elegir proveedor de base de datos remota y conectar
