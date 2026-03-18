# SOLDYMEG — Sitio Web + Panel Admin
**Stack:** HTML · CSS · JS · PHP · MySQL (XAMPP)

---

## 📁 Estructura de Carpetas

```
soldymeg/
├── index.html                    ← Página principal (landing)
├── .htaccess                     ← Config Apache
├── README.md
│
├── css/
│   ├── styles.css                ← Estilos landing page
│   ├── login.css                 ← Estilos login admin
│   └── dashboard.css             ← Estilos dashboard admin
│
├── js/
│   ├── scripts.js                ← JS landing page
│   ├── login.js                  ← JS login
│   └── dashboard.js              ← JS dashboard completo
│
├── assets/
│   ├── img/                      ← Imágenes
│   ├── icons/                    ← Iconos SVG
│   └── fonts/                    ← Fuentes locales
│
├── admin/
│   ├── login.html                ← Pantalla de acceso
│   └── dashboard.html            ← Panel administrativo
│       ├── Dashboard (KPIs)
│       ├── Cotizaciones (tabla + modal)
│       ├── Clientes (búsqueda)
│       ├── Analítica de visitas
│       └── Editor de contenido (todas las secciones)
│
├── backend/
│   ├── config/
│   │   ├── db.php                ← ⚙️ Conexión PDO MySQL
│   │   └── helpers.php           ← CORS, JSON, sanitización
│   └── api/
│       ├── auth.php              ← Login / logout / tokens
│       ├── cotizaciones.php      ← CRUD cotizaciones
│       ├── visitas.php           ← Analítica
│       ├── contenido.php         ← CMS todas las secciones
│       └── clientes.php          ← Gestión clientes
│
└── database/
    ├── soldymeg_schema.sql       ← ⭐ Importar en phpMyAdmin
    └── generar_hash.php          ← Genera hash de contraseña
```

---

## 🚀 Instalación en XAMPP (paso a paso)

### 1. Copiar archivos
Copia la carpeta `soldymeg/` dentro de:
```
C:\xampp\htdocs\soldymeg\
```

### 2. Importar base de datos
1. Inicia **Apache** y **MySQL** desde el panel de XAMPP
2. Abre **http://localhost/phpmyadmin**
3. Haz clic en **"Importar"** (barra superior)
4. Selecciona el archivo `database/soldymeg_schema.sql`
5. Clic en **"Continuar"** — la BD `soldymeg_db` se creará sola ✓

### 3. Generar contraseña del admin
Abre en el navegador:
```
http://localhost/soldymeg/database/generar_hash.php
```
Copia el `UPDATE` SQL que aparece y ejecútalo en phpMyAdmin.  
Luego **elimina** el archivo `generar_hash.php`.

### 4. Acceder al panel
- **Sitio web:** http://localhost/soldymeg/
- **Login admin:** http://localhost/soldymeg/admin/login.html
- **Credenciales:** admin@soldymeg.com / Soldymeg2025! (o la que hayas definido)

---

## 🔌 API Endpoints

| Método | Ruta | Descripción |
|--------|------|-------------|
| POST | `/backend/api/auth.php` | Login |
| DELETE | `/backend/api/auth.php` | Logout |
| GET/POST/PUT | `/backend/api/cotizaciones.php` | Cotizaciones |
| GET/POST | `/backend/api/visitas.php` | Analítica |
| GET/PUT | `/backend/api/contenido.php?seccion=X` | CMS |
| GET/PUT | `/backend/api/clientes.php` | Clientes |

---

## 📊 Módulos del Dashboard

| Módulo | Funcionalidad |
|--------|--------------|
| Dashboard | KPIs: cotizaciones, clientes, visitas, pendientes |
| Cotizaciones | Tabla filtrable, modal con cambio de estado y notas |
| Clientes | Tabla con búsqueda en tiempo real |
| Analítica | Gráfica de barras por día, dispositivos, páginas top |
| Editor Hero | Editar badge, títulos, descripción, estadísticas |
| Editor Servicios | Editar cada uno de los 6 servicios |
| Editor Nosotros | Editar sección y 4 características |
| Editor Proceso | Editar los 4 pasos del proceso |
| Editor Contacto | Editar CTA, teléfono, WhatsApp, horario |

---

© 2025 SOLDYMEG — Servicios Estructurales
# soldynegwebpage
