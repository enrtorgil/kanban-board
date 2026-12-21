<?php

return [

    'project' => [
        'name' => 'Rediseño de la web',
        'description' => 'Proyecto de ejemplo para curiosear: arrastra las tarjetas entre columnas, abre una tarea para ver su detalle o filtra el tablero por persona, prioridad o etiqueta.',
    ],

    'labels' => [
        'design' => 'Diseño',
        'docs' => 'Documentación',
    ],

    'roles' => [
        'frontend' => 'Desarrollo frontend',
        'designer' => 'Diseño de producto',
        'backend' => 'Desarrollo backend',
    ],

    'tasks' => [
        'research' => [
            'title' => 'Entrevistar a cinco clientes sobre la web actual',
            'description' => "Descubrir qué buscan primero y dónde se pierden.\n\n- Preparar un guion corto\n- Grabar las sesiones (con permiso)\n- Resumir las conclusiones en una página",
            'subtasks' => ['a' => 'Escribir el guion de la entrevista', 'b' => 'Cerrar las cinco sesiones'],
            'comment' => 'Hecho. La conclusión principal: nadie encuentra la página de precios desde el inicio.',
        ],
        'wireframes' => [
            'title' => 'Wireframes de inicio, precios y contacto',
            'description' => 'Baja fidelidad, solo cajas grises. Validamos la estructura antes de meter color.',
            'subtasks' => ['a' => 'Inicio', 'b' => 'Precios', 'c' => 'Contacto'],
        ],
        'design_system' => [
            'title' => 'Sistema de diseño básico: colores, tipografía y botones',
            'description' => "Que sea pequeño:\n\n1. Paleta de colores con variantes clara y oscura\n2. Escala tipográfica\n3. Botones y campos de formulario",
            'subtasks' => ['a' => 'Paleta de colores', 'b' => 'Escala tipográfica', 'c' => 'Botones y campos'],
            'comment' => 'He compartido la primera versión en el archivo de diseño. Se aceptan comentarios hasta el viernes.',
        ],
        'auth' => [
            'title' => 'Inicio de sesión y recuperación de contraseña para clientes',
            'description' => 'Email y contraseña. Limitar los intentos del formulario y enviar el enlace sin desvelar si el email existe.',
            'subtasks' => ['a' => 'Formulario de inicio de sesión', 'b' => 'Email de recuperación'],
            'comment' => 'La plantilla del email de recuperación está lista, falta el texto definitivo.',
        ],
        'homepage' => [
            'title' => 'Maquetar la nueva página de inicio',
            'description' => 'Seguir el wireframe aprobado. Primero móvil.',
        ],
        'contact_form_bug' => [
            'title' => 'El formulario de contacto envía el mensaje dos veces',
            'description' => "**Pasos para reproducirlo**\n\n1. Rellenar el formulario\n2. Hacer doble clic en Enviar\n\n**Esperado:** un mensaje. **Real:** dos.",
            'comment' => 'Debería bastar con desactivar el botón tras el primer clic.',
        ],
        'seo' => [
            'title' => 'Títulos y descripciones para cada página',
            'description' => 'Un título y una descripción únicos por página, de menos de 60 y 155 caracteres.',
            'subtasks' => ['a' => 'Listar todas las páginas', 'b' => 'Escribir los textos'],
        ],
        'api_docs' => [
            'title' => 'Documentar la API pública',
            'description' => 'Endpoints, parámetros y un ejemplo por llamada.',
        ],
        'analytics' => [
            'title' => 'Analítica respetuosa con la privacidad',
            'description' => 'Sin cookies ni datos personales. Contar visitas y las páginas más vistas.',
        ],
        'dark_mode' => [
            'title' => 'Modo oscuro',
            'description' => 'Seguir la preferencia del sistema y dejar cambiarlo a mano.',
        ],
        'performance' => [
            'title' => 'Imágenes en formatos modernos y con carga diferida',
            'description' => 'Servir WebP o AVIF con alternativa y cargar las imágenes de abajo solo cuando hagan falta.',
        ],
        'i18n' => [
            'title' => 'Traducir la web al inglés',
            'description' => 'Primero, sacar todos los textos a archivos de traducción.',
        ],
    ],

    'extra' => [
        'roles' => [
            'qa' => 'Calidad',
            'marketing' => 'Marketing',
        ],
        'mobile' => [
            'name' => 'App móvil',
            'description' => 'Primera versión de la app para iOS y Android con las funciones básicas de la web.',
            'tasks' => [
                'onboarding' => 'Pantallas de bienvenida y permisos',
                'push' => 'Notificaciones push de pedidos',
                'offline' => 'Catálogo disponible sin conexión',
                'crash' => 'La app se cierra al girar la pantalla en el carrito',
                'store' => 'Fichas de App Store y Google Play',
                'beta' => 'Beta cerrada con veinte usuarios',
                'icon' => 'Icono de la app y pantalla de carga',
            ],
        ],
        'launch' => [
            'name' => 'Campaña de lanzamiento',
            'description' => 'Todo lo necesario para anunciar la nueva web: correo, redes y prensa.',
            'labels' => ['social' => 'Redes', 'email' => 'Correo', 'press' => 'Prensa'],
            'tasks' => [
                'newsletter' => 'Correo de anuncio a la lista de clientes',
                'social' => 'Calendario de publicaciones en redes',
                'press' => 'Nota de prensa y lista de medios',
                'video' => 'Vídeo corto con las novedades',
                'landing' => 'Página de la campaña',
                'ads' => 'Presupuesto y público de los anuncios',
            ],
        ],
    ],

];
