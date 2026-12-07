<?php

/*
 * This file is part of the Nousee Seeder package.
 *
 * (c) 2026 Nousee Solutions — Developed by Nousee Solutions
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
/**
 * Datos ficticios en español con RNG determinista (estilo Laravel).
 */

declare(strict_types=1);

namespace Nousee\Database\Factories;

final class FakeDataFactory
{
    private const FIRST_NAMES = [
        'Alejandro', 'Ana', 'Andrés', 'Beatriz', 'Carlos', 'Carmen', 'Cristina', 'Daniel',
        'David', 'Elena', 'Fernando', 'Gema', 'Guillermo', 'Héctor', 'Ignacio', 'Inés',
        'Javier', 'Jorge', 'José', 'Juana', 'Laura', 'Lorena', 'Lucía', 'Manuel',
        'María', 'Marta', 'Miguel', 'Natalia', 'Óscar', 'Pablo', 'Patricia', 'Pedro',
        'Raquel', 'Roberto', 'Rocío', 'Rubén', 'Sara', 'Sergio', 'Sonia', 'Sylvia',
        'Tomás', 'Vanesa', 'Verónica', 'Víctor',
    ];

    private const LAST_NAMES = [
        'Alonso', 'Álvarez', 'Aranda', 'Barbero', 'Benítez', 'Cabrera', 'Calvo', 'Campos',
        'Cano', 'Carrasco', 'Castillo', 'Cazorla', 'Chacón', 'Cifuentes', 'Collado', 'Crespo',
        'Delgado', 'Dominguez', 'Durán', 'Esteban', 'Fernández', 'Ferrer', 'Frutos', 'Galan',
        'García', 'Gil', 'Gómez', 'González', 'Guerrero', 'Herrera', 'Ibáñez', 'Jiménez',
        'Ledesma', 'López', 'Madero', 'Marín', 'Martín', 'Medina', 'Mendoza', 'Molina',
        'Moreno', 'Navarro', 'Ortega', 'Otero', 'Palacios', 'Pastor', 'Peña', 'Pérez',
        'Ramírez', 'Ramos', 'Redondo', 'Reyes', 'Rodríguez', 'Romero', 'Salas', 'Sanchís',
        'Sánchez', 'Serrano', 'Soto', 'Talavera', 'Torres', 'Vargas', 'Vega', 'Villar',
    ];

    private const COMPANY_PREFIX = [
        'Ibérica', 'Mediterránea', 'Atlántica', 'Peninsular', 'Central', 'Hispánica',
        'Cantábrica', 'Levantina', 'Bética', 'Dorada', 'Emergente', 'Avanzada',
        'Unificada', 'Integrada', 'Global', 'Euro', 'Ibero', 'Nova', 'Aurea', 'Vector',
    ];

    private const COMPANY_CORE = [
        'Tecnologías', 'Sistemas', 'Soluciones', 'Servicios', 'Suministros', 'Instalaciones',
        'Distribuciones', 'Consultoría', 'Ingeniería', 'Logística', 'Mantenimientos',
        'Automatismos', 'Certificados', 'Componentes', 'Estructuras', 'Refrigeración',
        'Comunicaciones', 'Energía', 'Construcciones', 'Industrias',
    ];

    private const COMPANY_SUFFIX = ['S.L.', 'S.A.', 'S.L.U.', 'S.Coop.', 'S.A.U.'];

    private const CITIES = [
        'Madrid', 'Barcelona', 'Valencia', 'Sevilla', 'Zaragoza', 'Málaga', 'Murcia',
        'Bilbao', 'Alicante', 'Valladolid', 'Vigo', 'Gijón', 'Granada', 'Pamplona',
        'Santander', 'Burgos', 'Logroño', 'Badajoz', 'Albacete', 'Huelva', 'León',
        'Córdoba', 'Toledo', 'Guadalajara', 'Cáceres', 'Salamanca', 'Lleida', 'Cádiz',
    ];

    private const PROVINCES = [
        'Madrid', 'Barcelona', 'Valencia', 'Sevilla', 'Zaragoza', 'Málaga', 'Murcia',
        'Bizkaia', 'Alicante', 'Valladolid', 'Pontevedra', 'Asturias', 'Granada',
        'Navarra', 'Cantabria', 'Burgos', 'La Rioja', 'Badajoz', 'Albacete', 'Huelva',
    ];

    private const STREETS = [
        'Calle Mayor', 'Avenida de la Constitución', 'Paseo del Prado', 'Calle del Carmen',
        'Avenida de América', 'Plaza Mayor', 'Camino de las Viñas', 'Calle Jardines',
        'Polígono Industrial La Vega', 'Calle San Vicente', 'Avenida del Puerto',
        'Calle Ribera del Ebro', 'Pasaje de las Flores', 'Calle del Hierro',
    ];

    private const PRODUCT_CATEGORIES = ['Hardware', 'Software', 'Periféricos', 'Redes', 'Consumibles', 'Climatización'];

    private const PRODUCT_CORE = [
        'Servidor Rack', 'Portátil Pro', 'Monitor LED', 'Switch Giga', 'Router VPN',
        'Impresora Láser', 'Tablet Industrial', 'Escáner Doc', 'Cámara IP', 'NVR 16CH',
        'Split Inverter', 'Ventilador Lineal', 'SAI 1500VA', 'Cable Cat6', 'Aurea PC',
    ];

    private const PRODUCT_MODELS = ['2400', 'X-500', 'ProMax', 'Lite', 'Turbo', 'Eco', 'XL', 'MkII', 'G2', '2026'];

    private const SERVICE_NAMES = [
        'Mantenimiento preventivo', 'Instalación en obra', 'Auditoría de seguridad',
        'Soporte remoto mensual', 'Puesta en marcha', 'Formación in-company',
        'Consultoría de proceso', 'Reparación urgente', 'Renta de equipos',
        'Licencia anual de uso', 'Gestión de incidencias', 'Copia de seguridad gestionada',
    ];

    private const TICKET_TITLES = [
        'El equipo no enciende', 'Pantalla en negro tras el arranque', 'Ruido anómalo en el motor',
        'Fallo intermitente de red', 'No imprime desde la tercera planta', 'Error 0x45 al iniciar sesión',
        'La cerradura no responde al mando', 'Fuga de agua en la unidad interior',
        'Aviso de temperatura elevada', 'Se ha caído la conexión VPN', 'No llega el correo al cliente',
        'Petición de recambio de batería', 'Consulta sobre factura pendiente',
        'Solicitud de ampliación de licencias', 'Equipo atascado en la banda de salida',
        'Servicio caído tras actualización', 'Rendimiento degradado desde el lunes',
        'Duda sobre garantía del producto', 'Pantalla táctil sin respuesta', 'Alarma sonora continua',
    ];

    private const PROJECT_NAMES = [
        'Migración de CPD', 'Despliegue de red nacional', 'Implantación ERP', 'Renovación de flota',
        'Certificación ISO', 'Nueva línea de producción', 'Centralización de backup',
        'Reforma de oficinas', 'Desarrollo portal cliente', 'Cambio de proveedor cloud',
        'Apertura delegación norte', 'Plan de continuidad de negocio',
    ];

    private const DOCUMENT_TITLES = [
        'Presupuesto oficial', 'Condiciones de servicio', 'Certificado de garantía',
        'Manual de usuario', 'Acta de entrega', 'Esquema de instalación',
        'Política de mantenimiento', 'Hoja de conformidad', 'Listado de materiales',
    ];

    private const DOMAINS = ['nousee-demo.es', 'dibaia-demo.com', 'acme-espana.es', 'democorp.es', 'portalcliente.es'];
    private const EMAIL_DOMAINS = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.es', 'empresa-demo.es'];
    private const INDUSTRY_FALLBACK = ['Tecnología', 'Servicios', 'Construcción', 'Retail', 'Logística', 'Salud', 'Educación'];
    private const CAMPAIGN_TYPES = ['Email', 'Webinar', 'Telemarketing', 'Evento', 'Campaña PPC'];

    private const JOB_TITLES = [
        'Director/a de Operaciones', 'Gerente de Compras', 'Jefe/a de Servicio',
        'Responsable de Mantenimiento', 'Gerente de Cuentas', 'Directora Financiera',
        'Responsable de Calidad', 'Jefe/a de Obra', 'Coordinador/a Técnico',
        'Director Comercial', 'Responsable IT', 'Gerente General',
    ];

    private const DEPARTMENTS = [
        'Comercial', 'Administración', 'Operaciones', 'Mantenimiento', 'Calidad',
        'Compras', 'Logística', 'IT', 'Atención al cliente', 'Dirección',
    ];

    /** @var array<int, string> Caché de nombres de ficha generados (para emails únicos). */
    private array $generatedFullNames = [];

    public function __construct(int $seed)
    {
        mt_srand($seed);
    }

    // ── Primitivas RNG ──────────────────────────────────────────────────────

    /**
     * int
     * @param int $min
     * @param int $max
     * @return int
     */
    public function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    /**
     * float
     * @param float $min
     * @param float $max
     * @param int $decimals
     * @return float
     */
    public function float(float $min, float $max, int $decimals = 2): float
    {
        $value = $min + mt_rand() / mt_getrandmax() * ($max - $min);
        return round($value, $decimals);
    }

    /** @param array<mixed> $items */
    public function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    /**
     * chance
     * @param float $probability
     * @return bool
     */
    public function chance(float $probability): bool
    {
        return (mt_rand() / mt_getrandmax()) < $probability;
    }

    /** @return string|null Clave aleatoria de un array (para pools etiquetados). */
    public function pickKey(array $items): ?string
    {
        $keys = array_keys($items);
        return $keys === [] ? null : $keys[array_rand($keys)];
    }

    // ── Generadores de ficha ────────────────────────────────────────────────

    /**
     * firstName
     * @return string
     */
    public function firstName(): string
    {
        return self::FIRST_NAMES[$this->int(0, count(self::FIRST_NAMES) - 1)];
    }

    /**
     * lastName
     * @return string
     */
    public function lastName(): string
    {
        return self::LAST_NAMES[$this->int(0, count(self::LAST_NAMES) - 1)];
    }

    /**
     * fullName
     * @return string
     */
    public function fullName(): string
    {
        $name = $this->firstName() . ' ' . $this->lastName();
        // Email único sin colisiones: añadimos índice cuando se repita.
        if (in_array($name, $this->generatedFullNames, true)) {
            $name .= ' ' . $this->int(2, 99);
        }
        $this->generatedFullNames[] = $name;
        return $name;
    }

    /**
     * companyName
     * @return string
     */
    public function companyName(): string
    {
        $suffix = $this->chance(0.8) ? ' ' . $this->pick(self::COMPANY_SUFFIX) : '';
        return sprintf(
            '%s %s%s',
            $this->pick(self::COMPANY_PREFIX),
            $this->pick(self::COMPANY_CORE),
            $suffix
        );
    }

    /**
     * email
     * @param string $seedName
     * @return string
     */
    public function email(?string $seedName = null): string
    {
        $base = $seedName ?? ($this->firstName() . '.' . $this->lastName());
        // Transliteración SIEMPRE: los emails no admiten acentos (Óscar → oscar).
        $base = (string) iconv('UTF-8', 'ASCII//TRANSLIT', $base);
        $base = strtolower((string) preg_replace('/[^a-zA-Z0-9.]/', '', $base));
        $base = (string) preg_replace('/\s+/', '', $base);
        return ($base !== '' ? $base : 'demo' . $this->int(1, 9999))
            . $this->int(1, 999) . '@' . $this->pick(self::EMAIL_DOMAINS);
    }

    /**
     * phone
     * @return string
     */
    public function phone(): string
    {
        return sprintf('9%02d %03d %03d', $this->int(10, 99), $this->int(100, 999), $this->int(100, 999));
    }

    /**
     * mobile
     * @return string
     */
    public function mobile(): string
    {
        return sprintf('6%02d %02d %02d %02d', $this->int(0, 99), $this->int(10, 99), $this->int(10, 99), $this->int(10, 99));
    }

    /**
     * website
     * @return string
     */
    public function website(): string
    {
        return 'https://www.' . $this->pick(self::DOMAINS);
    }

    /**
     * city
     * @return string
     */
    public function city(): string
    {
        return $this->pick(self::CITIES);
    }

    /**
     * state
     * @return string
     */
    public function state(): string
    {
        return $this->pick(self::PROVINCES);
    }

    /**
     * postalCode
     * @return string
     */
    public function postalCode(): string
    {
        return (string) $this->int(10000, 52999);
    }

    /**
     * country
     * @return string
     */
    public function country(): string
    {
        return 'España';
    }

    /**
     * streetAddress
     * @return string
     */
    public function streetAddress(): string
    {
        return sprintf('%s, %d', $this->pick(self::STREETS), $this->int(1, 120));
    }

    /**
     * productName
     * @return string
     */
    public function productName(): string
    {
        return sprintf('%s %s %d', $this->pick(self::PRODUCT_CORE), $this->pick(self::PRODUCT_MODELS), $this->int(100, 999));
    }

    /**
     * productCategory
     * @return string
     */
    public function productCategory(): string
    {
        return $this->pick(self::PRODUCT_CATEGORIES);
    }

    /**
     * serviceName
     * @return string
     */
    public function serviceName(): string
    {
        return sprintf('%s — %s %d', $this->pick(self::SERVICE_NAMES), $this->pick(self::PRODUCT_CATEGORIES), $this->int(1, 99));
    }

    /**
     * ticketTitle
     * @return string
     */
    public function ticketTitle(): string
    {
        return sprintf('%s (ref. %04d)', $this->pick(self::TICKET_TITLES), $this->int(1, 9999));
    }

    /**
     * ticketDescription
     * @return string
     */
    public function ticketDescription(): string
    {
        return sprintf(
            'El cliente reporta %s. Se ha comprobado el equipo en sitio y se requiere revisión ' .
            'por parte del servicio técnico. Prioridad estimada según acuerdo de nivel de servicio.',
            strtolower($this->pick(self::TICKET_TITLES))
        );
    }

    /**
     * projectName
     * @return string
     */
    public function projectName(): string
    {
        return sprintf('%s — %s %d', $this->pick(self::PROJECT_NAMES), $this->city(), $this->int(2026, 2030));
    }

    /**
     * documentTitle
     * @return string
     */
    public function documentTitle(): string
    {
        return sprintf('%s %04d', $this->pick(self::DOCUMENT_TITLES), $this->int(1, 9999));
    }

    /**
     * url
     * @return string
     */
    public function url(): string
    {
        return 'https://docs.' . $this->pick(self::DOMAINS) . '/' . $this->int(1000, 9999) . '.pdf';
    }

    /**
     * description
     * @return string
     */
    public function description(): string
    {
        return sprintf(
            'Registro generado para demostración. Cliente ubicado en %s, sector %s. ' .
            'Datos ficticios creados por el seeder de Nousee.',
            $this->city(),
            $this->pick(self::INDUSTRY_FALLBACK)
        );
    }

    /**
     * potentialName
     * @return string
     */
    public function potentialName(): string
    {
        return sprintf('Oportunidad %s — %s', $this->pick(self::PRODUCT_CATEGORIES), $this->city());
    }

    /**
     * campaignType
     * @return string
     */
    public function campaignType(): string
    {
        return $this->pick(self::CAMPAIGN_TYPES);
    }

    /**
     * jobTitle
     * @return string
     */
    public function jobTitle(): string
    {
        return $this->pick(self::JOB_TITLES);
    }

    /**
     * department
     * @return string
     */
    public function department(): string
    {
        return $this->pick(self::DEPARTMENTS);
    }

    /**
     * Fecha coherente dentro de una ventana temporal.
     *
     * @return string Y-m-d
     */
    public function pastDate(int $maxDaysBack, int $minDaysBack = 0): string
    {
        $days = $this->int($minDaysBack, $maxDaysBack);
        $ts = time() - $days * 86400;
        return date('Y-m-d', $ts);
    }

    /**
     * Fecha futura (cierres previstos, garantías...).
     *
     * @return string Y-m-d
     */
    public function futureDate(int $maxDaysAhead, int $minDaysAhead = 1): string
    {
        return date('Y-m-d', time() + $this->int($minDaysAhead, $maxDaysAhead) * 86400);
    }

    /**
     * Contraseña aleatoria para usuarios demo (solo se imprime en consola).
     * Usa CSPRNG a propósito: las contraseñas NO deben ser reproducibles
     * aunque la semilla del RNG lo sea.
     */
    public function randomPassword(): string
    {
        return 'Demo' . strtoupper(bin2hex(random_bytes(3))) . '!' . random_int(10, 99);
    }

    /**
     * Momento de creación simulado: día aleatorio dentro de la ventana
     * temporal + hora laboral (8:00-19:59) con minutos y segundos variados.
     */
    public function pastDateTime(int $maxDaysBack, int $minDaysBack = 0): \DateTimeImmutable
    {
        $days = $this->int($minDaysBack, max($minDaysBack, $maxDaysBack));
        $ts = time() - $days * 86400;
        $ts -= $ts % 86400; // inicio del día local
        $ts += $this->int(8, 19) * 3600 + $this->int(0, 59) * 60 + $this->int(0, 59);
        return (new \DateTimeImmutable())->setTimestamp($ts);
    }

    /**
     * Modificación posterior simulada (estrategia 60/40): null = registro sin
     * modificar (60%). En el 40% restante devuelve un instante entre la
     * creación y el presente (máx. 90 días después), nunca futuro.
     */
    public function modificationAfter(\DateTimeImmutable $created): ?\DateTimeImmutable
    {
        if (!$this->chance(0.4)) {
            return null;
        }
        $maxOffset = min(90 * 86400, time() - $created->getTimestamp());
        if ($maxOffset < 1) {
            return null; // Creado hace segundos: no cabe modificación plausible.
        }
        $ts = $created->getTimestamp() + $this->int(1, (int) $maxOffset);
        return (new \DateTimeImmutable())->setTimestamp(min($ts, time()));
    }
}
