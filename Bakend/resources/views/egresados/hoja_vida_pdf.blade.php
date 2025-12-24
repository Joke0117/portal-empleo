<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Hoja de Vida - {{ $egresado->egresado_nombres ?? '' }} {{ $egresado->egresado_apellidos ?? '' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #333;
            padding: 30px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #005CA4;
            padding-bottom: 15px;
        }

        .header h1 {
            color: #005CA4;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 10px;
            color: #666;
        }

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            background-color: #005CA4;
            color: white;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-row {
            display: table-row;
        }

        .info-label {
            display: table-cell;
            width: 35%;
            padding: 5px 10px;
            background-color: #f5f5f5;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
        }

        .info-value {
            display: table-cell;
            width: 65%;
            padding: 5px 10px;
            border-bottom: 1px solid #ddd;
        }

        .item-box {
            background-color: #f9f9f9;
            border-left: 4px solid #005CA4;
            padding: 12px;
            margin-bottom: 12px;
        }

        .item-box h3 {
            color: #005CA4;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .item-box p {
            margin: 3px 0;
            font-size: 10px;
        }

        .item-box .dates {
            color: #666;
            font-style: italic;
            font-size: 9px;
            margin-top: 5px;
        }

        .perfil-text {
            text-align: justify;
            line-height: 1.6;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 4px;
        }

        .footer {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        .no-data {
            color: #999;
            font-style: italic;
            padding: 10px;
        }
    </style>
</head>
<body>
    {{-- ENCABEZADO --}}
    <div class="header">
        <h1>{{ $egresado->egresado_nombres ?? '' }} {{ $egresado->egresado_apellidos ?? '' }}</h1>
        <p>{{ $egresado->tipo_documento_nombre ?? 'Documento' }}: {{ $egresado->egresado_documento ?? 'N/A' }}</p>
        <p>{{ $egresado->email ?? 'Sin email' }} | {{ $egresado->telefono_movil ?? 'Sin teléfono' }}</p>
    </div>

    {{-- PERFIL PROFESIONAL --}}
    @if($egresado->perfil_profesional)
    <div class="section">
        <div class="section-title">Perfil Profesional</div>
        <div class="perfil-text">
            {{ $egresado->perfil_profesional }}
        </div>
    </div>
    @endif

    {{-- DATOS PERSONALES --}}
    <div class="section">
        <div class="section-title">Información Personal</div>
        <div class="info-grid">
            @if($egresado->fecha_nacimiento)
            <div class="info-row">
                <div class="info-label">Fecha de Nacimiento:</div>
                <div class="info-value">{{ \Carbon\Carbon::parse($egresado->fecha_nacimiento)->format('d/m/Y') }}</div>
            </div>
            @endif
            
            @if($egresado->genero_nombre)
            <div class="info-row">
                <div class="info-label">Género:</div>
                <div class="info-value">{{ $egresado->genero_nombre }}</div>
            </div>
            @endif

            @if($egresado->municipio_residencia_nombre)
            <div class="info-row">
                <div class="info-label">Residencia:</div>
                <div class="info-value">
                    {{ $egresado->municipio_residencia_nombre }}, {{ $egresado->departamento_residencia_nombre ?? '' }}
                </div>
            </div>
            @endif

            @if($egresado->aspiracion_salarial_descripcion)
            <div class="info-row">
                <div class="info-label">Aspiración Salarial:</div>
                <div class="info-value">{{ $egresado->aspiracion_salarial_descripcion }}</div>
            </div>
            @endif
        </div>
    </div>

    {{-- FORMACIÓN ACADÉMICA --}}
    <div class="section">
        <div class="section-title">Formación Académica</div>
        @if(isset($egresado->formaciones) && count($egresado->formaciones) > 0)
            @foreach($egresado->formaciones as $formacion)
            <div class="item-box">
                <h3>{{ $formacion->titulo ?? $formacion->profesion ?? 'Título no especificado' }}</h3>
                @if($formacion->profesion)
                <p><strong>Profesión:</strong> {{ $formacion->profesion }}</p>
                @endif
                @if($formacion->nivel_educativo_nombre)
                <p><strong>Nivel:</strong> {{ $formacion->nivel_educativo_nombre }}</p>
                @endif
                @if($formacion->pais_nombre)
                <p><strong>País:</strong> {{ $formacion->pais_nombre }}</p>
                @endif
                @if($formacion->fecha_finalizacion)
                <p class="dates">Finalizado: {{ \Carbon\Carbon::parse($formacion->fecha_finalizacion)->format('Y') }}</p>
                @endif
            </div>
            @endforeach
        @else
            <p class="no-data">No hay formación académica registrada.</p>
        @endif
    </div>

    {{-- EXPERIENCIA LABORAL --}}
    <div class="section">
        <div class="section-title">Experiencia Laboral</div>
        @if(isset($egresado->experiencias) && count($egresado->experiencias) > 0)
            @foreach($egresado->experiencias as $exp)
            <div class="item-box">
                <h3>{{ $exp->nombre_cargo ?? 'Cargo no especificado' }}</h3>
                @if($exp->ocupacion)
                <p><strong>Ocupación:</strong> {{ $exp->ocupacion }}</p>
                @endif
                <p class="dates">
                    {{ $exp->fecha_inicio ? \Carbon\Carbon::parse($exp->fecha_inicio)->format('m/Y') : 'N/A' }} - 
                    {{ $exp->fecha_finalizacion ? \Carbon\Carbon::parse($exp->fecha_finalizacion)->format('m/Y') : 'Actual' }}
                </p>
            </div>
            @endforeach
        @else
            <p class="no-data">No hay experiencia laboral registrada.</p>
        @endif
    </div>

    {{-- PIE DE PÁGINA --}}
    <div class="footer">
        <p>Documento generado el {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</p>
        <p>Sistema de Portal de Empleo - INCA</p>
    </div>
</body>
</html>