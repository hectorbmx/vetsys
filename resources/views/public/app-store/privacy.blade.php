@extends('layouts.app-store')

@section('title', 'Política de privacidad')
@section('description', 'Política de privacidad de VetSys.')

@section('content')
    <p class="eyebrow">Privacidad</p>
    <h1>Política de privacidad de VetSys</h1>

    <p>
        VetSys respeta la privacidad de sus usuarios. No vendemos, alquilamos
        ni comercializamos informacion personal. Tampoco utilizamos los datos
        de nuestros usuarios con fines publicitarios.
    </p>

    <h2>Informacion que procesamos</h2>
    <p>
        Procesamos unicamente la informacion necesaria para crear y administrar
        cuentas, permitir el acceso a la aplicacion y ofrecer sus funciones.
        Esto puede incluir datos de cuenta y la informacion operativa que los
        usuarios registren voluntariamente dentro de VetSys.
    </p>

    <h2>Como usamos la informacion</h2>
    <p>
        La informacion se utiliza exclusivamente para prestar, mantener,
        proteger y mejorar el servicio solicitado por el usuario. No se utiliza
        para generar perfiles publicitarios ni se vende a terceros.
    </p>

    <h2>Divulgacion de informacion</h2>
    <p>
        No compartimos informacion personal con terceros, salvo cuando sea
        necesario para operar el servicio, cumplir una obligacion legal o
        proteger la seguridad de los usuarios y de la plataforma.
    </p>

    <h2>Google Calendar</h2>
    <p>
        Con tu autorización, VetSys crea un calendario llamado Visitas VetSys y
        crea, actualiza o elimina allí los eventos de tu Planificador. Los eventos
        incluyen un título genérico, la fecha, la hora si está definida y un enlace
        al Planificador. Los nombres de clientes y caballos, las tareas y las notas
        de la visita permanecen en VetSys.
    </p>
    <p>
        Para mantener la conexión, VetSys guarda el identificador del calendario
        y un token de renovación cifrado, asociado a tu cuenta de VetSys.
        Este permiso se usa para gestionar el calendario de la integración.
        Al desconectar Google Calendar desde VetSys, se elimina el token guardado
        y se detiene la sincronización. El calendario y los eventos ya publicados
        pueden administrarse desde tu cuenta de Google.
    </p>
    <p>
        VetSys utiliza la información recibida de las APIs de Google Workspace conforme
        a la <a href="https://developers.google.com/workspace/workspace-api-user-data-developer-policy">política de datos de usuario de Google Workspace</a>,
        incluidos sus requisitos de uso limitado.
    </p>

    <h2>Conservacion y solicitudes</h2>
    <p>
        Conservamos la informacion mientras sea necesaria para proporcionar el
        servicio. Los usuarios pueden solicitar informacion, correccion o
        eliminacion de sus datos comunicandose con nuestro equipo.
    </p>

    <div class="contact">
        <p><strong>Contacto de privacidad</strong></p>
        <p><a href="mailto:soporte@hdoc.vet">soporte@hdoc.vet</a></p>
        <p>Última actualización: 13 de diciembre de 2026.</p>
    </div>
@endsection
