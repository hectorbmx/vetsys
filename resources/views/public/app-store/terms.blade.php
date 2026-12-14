@extends('layouts.app-store')

@section('title', 'Condiciones del Servicio')
@section('description', 'Condiciones de uso de VetSys para clínicas y equipos veterinarios.')

@section('content')
    <h1>Condiciones del Servicio de VetSys</h1>
    <p>VetSys ofrece herramientas para administrar clínicas veterinarias, registrar su actividad y planificar visitas.</p>

    <h2>Cuenta y permisos</h2>
    <p>
        Usa la cuenta que te asignó tu clínica y protege tus credenciales. La clínica administra
        los permisos de su equipo. Si detectas un acceso que no reconoces, avisa a tu clínica
        o al equipo de soporte de VetSys.
    </p>

    <h2>Uso del servicio</h2>
    <p>
        Usa VetSys para las actividades que tu clínica te autorice. Registra información que
        estés autorizado a gestionar y revisa los datos antes de usarlos para tomar decisiones.
        Las decisiones clínicas son responsabilidad del equipo veterinario.
    </p>

    <h2>Google Calendar</h2>
    <p>
        La conexión es opcional y requiere tu autorización. VetSys puede crear, actualizar
        o eliminar eventos de tus visitas en el calendario Visitas VetSys. Puedes detener
        la sincronización desde el Planificador. Los eventos publicados pueden administrarse
        desde Google Calendar.
    </p>

    <h2>Privacidad y soporte</h2>
    <p>
        Consulta nuestra <a href="{{ route('public.privacy') }}">Política de privacidad</a>
        para conocer cómo se usa la información. Para consultas sobre el servicio, escribe
        a <a href="mailto:soporte@hdoc.vet">soporte@hdoc.vet</a>.
    </p>

    <p>Última actualización: 13 de diciembre de 2026.</p>
@endsection
