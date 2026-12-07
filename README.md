<div align="center">

# Nousee Seeder

**Seeder de datos demo para Nousee/VTigerCRM — estilo `artisan` de Laravel**

Genera miles de registros ficticios coherentes para preparar demos de clientes
y validar permisos, accesos y análisis temporales sobre una instancia limpia.

![License](https://img.shields.io/badge/license-MIT-blue.svg)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.3-777BB4?logo=php&logoColor=white)
![VTigerCRM](https://img.shields.io/badge/VTigerCRM-8.3.0-orange)
![M%C3%B3dulos](https://img.shields.io/badge/m%C3%B3dulos-20%20est%C3%A1ndar-brightgreen)
![Webservice](https://img.shields.io/badge/altas-vtws__create%20nativo-informational)

</div>

---

## ✨ Características

- **Alta 100% nativa**: registros creados vía `vtws_create` (el webservice de
  VTiger), respetando obligatorios, validaciones, workflows y permisos.
- **Orden por dependencias**: maestros → comerciales → ofertas → pedidos →
  facturas → servicio → proyectos (nunca se crea un ticket sin su cuenta).
- **Fechas repartidas temporalmente**: `createdtime`/`modifiedtime` se
  distribuyen en una ventana configurable (por defecto 6 meses) para análisis
  temporales realistas.
- **Usuarios demo**: 10 usuarios con roles, contraseñas seguras generadas al
  vuelo y ficheros de privilegios regenerados.
- **Conversión de leads**: el 30% de los leads se convierte a
  Contacto/Cuenta/Oportunidad con timeline coherente.
- **Permisos**: Recalcula las sharing rules de VTiger.
- **Determinista**: Semilla RNG permite reproducir los mismos datos.
- **Idempotente**: re-ejecutable sin romper la instancia.

## 📋 Requisitos y versiones compatibles

| Requisito     | Versión                                          |
| ------------- | ------------------------------------------------ |
| Nousee        | 1.2.0 o superior.                                |
| VTigerCRM     | 8.4.0 o superior.                                |
| PHP           | 8.3 o superior                                   |
| Base de datos | MariaDB 10 / MySQL                               |
| Usuario CRM   | Un usuario admin activo (`--user=1` por defecto) |

> [!IMPORTANT]
> **Módulos soportados**: únicamente los **módulos estándar de
> Nousee / VTigerCRM** (ver tabla inferior). Los módulos custom o de terceros
> **no** están soportados de forma automática. Puedes extender la utilidad
> creando tu propio seeder extendiendo `AbstractSeeder`.

> [!NOTE]
> La instancia debe estar **completa**, incluidas las tablas webservice
> (`vtiger_ws_entity`, `vtiger_ws_operation`, …), presentes en cualquier
> instalación estándar de VTigerCRM.

## 🚀 Instalación

**Paso 1 — Obtén el paquete**

```bash
git clone https://github.com/nousee/nousee-seeder.git
cd nousee-seeder
```

**Paso 2 — Copia los ficheros a la raíz de tu VTigerCRM**

La utilidad se instala **dentro** de la instancia (necesita el runtime de
VTiger y su conexión a base de datos):

```bash
cp -r database/ /var/www/html/nousee/database/
cp seeder /var/www/html/nousee/seeder
cd /var/www/html/nousee
```

**Paso 3 — Permisos de ejecución**

```bash
chmod +x seeder
```

**Paso 4 — Verifica la instalación**

```bash
./seeder --help          # debe mostrar las opciones
./seeder --dry-run       # genera muestras sin escribir nada en la BD
```

Si `--dry-run` funciona, el runtime de VTiger se cargó correctamente y puedes
sembrar datos.

## 🔐 Seguridad de despliegue

La utilidad es de **uso exclusivo por CLI**. En despliegues Apache/Nginx,
impide su acceso vía web con estas medidas (las dos primeras van incluidas):

**1. Protección en el código** — `seed.php` y `vtiger-runtime.php` abortan si
no se ejecutan por CLI (`PHP_SAPI`). Independiente del servidor web.

**2. Apache** — el paquete incluye `database/.htaccess` que deniega todo
acceso HTTP a esa carpeta (Apache lo aplica automáticamente al copiarla).

**3. Nginx** — añade esta regla al bloque `server` de tu instancia:

```nginx
location ^~ /database/ {
    deny all;
    return 404;
}
```

> [!NOTE]
> Verificación rápida: tras instalar, solicita
> `https://tu-crm.example.com/database/seeders/seed.php` — debe responder
> **403/404** (o una respuesta vacía de error), nunca ejecutar el seeder.

## ⚙️ Uso

```bash
./seeder [opciones]
```

| Opción          | Default    | Descripción                                    |
| --------------- | ---------- | ---------------------------------------------- |
| `--count=N`     | `500`      | Registros a crear por módulo                   |
| `--modules=A,B` | todos      | Siembra solo esos módulos (nombres canónicos)  |
| `--seed=N`      | `20261128` | Semilla RNG (mismos datos en cada ejecución)   |
| `--user=ID`     | `1`        | Usuario admin que ejecuta las altas            |
| `--spread=N`    | `180`      | Días hacia atrás para repartir las fechas      |
| `--force`       | —          | Permite ejecutar aunque ya existan registros   |
| `--dry-run`     | —          | Simulación sin escritura (muestras por módulo) |
| `--help`        | —          | Ayuda                                          |

### Ejemplos

```bash
./seeder --count=500                                  # demo completa (BD limpia)
./seeder --count=500 --force                          # añadir sobre datos existentes
./seeder --count=50 --modules=Accounts,Contacts,HelpDesk   # demo de soporte
./seeder --modules=Leads --count=1 --force            # convertir el 30% de los leads
./seeder --count=100 --force --seed=777               # más datos con otra semilla
```

### Comportamientos fijos

- **10 usuarios demo** por ejecución (constante `DEMO_USERS`). Sus
  contraseñas se generan aleatoriamente y **se imprimen una vez en consola**.
- **30% de los leads** no convertidos conocidos se convierte a
  Contacto/Cuenta/Oportunidad.
- Al final de todo, se **recalculan los permisos** y sharing rules una sola vez.

## 🧩 Módulos soportados (20 estándar)

Accounts · Contacts · Products · Services · Vendors · Leads · Potentials ·
Quotes · SalesOrder · PurchaseOrder · Invoice · Assets · HelpDesk ·
ServiceContracts · ModComments · Project · ProjectMilestone · ProjectTask ·
PriceBooks · Documents

## 📁 Estructura

```
seeder                          Ejecutable CLI (estilo artisan)
database/
├── seeders/
│   ├── seed.php                Entry point CLI
│   ├── {Modulo}Seeder.php      Un seeder por módulo
│   ├── AbstractSeeder.php      Bucle común (vtws_create, reintentos, fechas)
│   ├── Pipeline.php            Orden de dependencias y orquestación
│   └── Core/                   Bootstrap, runtime VTiger, generación, backdating…
└── factories/
    └── FakeDataFactory.php     Datos ficticios en español (RNG determinista)
```

## ⚠️ Aviso

Esta utilidad **escribe datos en la base de datos** de tu instancia. Está
pensada para **instancias de prueba/demo**: no ejecutes el seeder en un entorno
de producción salvo que asumas añadir registros ficticios a tus datos reales.

## 🐛 Solución de problemas

| Síntoma                                       | Solución                                                                                          |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `Permission … denied for name : X`            | Faltan las tablas `vtiger_ws_*` en tu BD (instalación incompleta)                                 |
| `Call to a member function Execute() on null` | El fichero `database/seeders/Core/vtiger-runtime.php` se incluyó fuera del scope global requerido |
| `Duplicar detectado` en el resumen            | Usa otra `--seed` al añadir datos con `--force`                                                   |
| Fallos puntuales en el resumen                | Revisa `logs/vtigercrm.log` buscando `[Seeder]`                                                   |
| Usuario demo no puede entrar                  | Regenera privilegios: ejecuta el seeder o _Sharing Access → Recalcular_                           |

## 📄 Licencia

Distribuido bajo la licencia **MIT**. Consulta el fichero
[`LICENSE`](LICENSE) para el texto completo.

---

<div align="center">

**Developed by [Nousee Solutions](https://github.com/nousee)**

</div>
