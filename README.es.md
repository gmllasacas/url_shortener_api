# API Acortador de URLs

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-8.x-FF2D20?style=flat&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat&logo=mysql&logoColor=white)

[English](README.md) | Español

> **Nota:** Este proyecto fue desarrollado como un reto técnico para una postulación laboral.

API RESTful para acortar URLs construida con Laravel 8 y Sanctum. Genera enlaces cortos compactos en Base62, ejecuta trabajos en segundo plano para extraer y guardar el título de la página, redirige a los visitantes registrando el conteo de visitas y expone un endpoint con las 100 URLs más accedidas.

# Requisitos principales

- Crear un endpoint POST que reciba como parámetro en el cuerpo la URL a acortar y devuelva en la respuesta una URL con la menor longitud posible.
- Usar trabajos en segundo plano/asíncronos para rastrear la URL acortada, extraer el título del sitio web y almacenarlo.
- Crear una ruta para redirigir a la URL original desde la URL acortada, por ejemplo de `https://localhost:3000/shorted/a` -> `https://en.wikipedia.org/wiki/Site`.
- Crear un endpoint GET que devuelva las 100 URLs más frecuentemente accedidas, incluyendo el título obtenido en el paso 2.

# Requisitos

- Entorno PHP 7.4.x / 8.0.x
- MySQL instalado
- [git](https://git-scm.com/book/en/v2/Getting-Started-Installing-Git)

# Instalación

1. Clonar el repositorio
```
git clone https://github.com/gmllasacas/url_shortener_api.git
```

2. Configurar el entorno

Copia `.env.example` a `.env` y modifícalo según sea necesario.

3. Ejecutar las migraciones y los seeders de la base de datos

```
php artisan migrate:fresh --seed
```

4. Generar la clave de la aplicación

```
php artisan key:generate
```

# Ejecución

5. Pruebas de API

Importa la colección y el entorno de Postman para probar la API.

- Colección: `documents/postman/laravel_case.postman_collection.json`
- Entorno: `documents/postman/laravel_case-local.postman_environment.json`

Define el valor correcto de `url-api-v1` en el entorno y selecciónalo en Postman.

6. Pruebas automatizadas

```
php artisan test
```
