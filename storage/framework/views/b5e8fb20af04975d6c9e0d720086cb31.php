<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($acta->folio); ?></title>
    <style>
        @page {
            size: letter portrait;
            margin: 10mm 14mm 18mm 14mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            color: #1A1A1A;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .header-logo {
            text-align: center;
            margin-bottom: 6pt;
        }
        .header-logo img {
            width: 265pt;
            height: auto;
        }
        .doc-title {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            color: #222222;
            margin: 2pt 0 12pt 0;
            line-height: 1.25;
        }
        .doc-number {
            font-size: 10.5pt;
            margin: 0 0 10pt 0;
        }
        .intro {
            text-align: justify;
            font-size: 10.5pt;
            margin: 0 0 12pt 0;
            line-height: 1.35;
        }
        .section-heading {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 8pt 0 5pt 0;
        }
        table.layout {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 6pt;
        }
        table.layout > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }
        td.col-left {
            width: 55%;
            padding-right: 8pt !important;
        }
        td.col-right {
            width: 45%;
            padding-left: 4pt !important;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.data-table td {
            border: 0.75pt solid #404040;
            padding: 3pt 5pt;
            vertical-align: middle;
            font-size: 10pt;
            word-wrap: break-word;
        }
        table.data-table td.lbl {
            width: 39%;
            background-color: #5B8AD2;
            color: #FFFFFF;
            font-weight: bold;
        }
        table.data-table td.val {
            width: 61%;
            background-color: #FFFFFF;
            color: #1A1A1A;
        }
        tr.firma-row td {
            height: 34pt;
        }
        table.img-box {
            width: 100%;
            border-collapse: collapse;
            border: 0.75pt solid #404040;
        }
        table.img-box td {
            border: 0.75pt solid #404040;
            padding: 4pt 5pt;
            vertical-align: top;
            height: 145pt;
            text-align: center;
        }
        .img-box-title {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.5pt;
            font-weight: bold;
            color: #1A1A1A;
            text-align: left;
            margin-bottom: 5pt;
        }
        .img-box-content {
            text-align: center;
            padding-top: 2pt;
        }
        .img-box-content img {
            max-width: 98%;
            max-height: 124pt;
        }
        .img-placeholder {
            color: #888888;
            font-size: 8.5pt;
            font-style: italic;
            padding-top: 46pt;
        }
        .meta-line {
            margin-top: 14pt;
            font-size: 7.5pt;
            color: #1A1A1A;
            line-height: 1.45;
        }
        .meta-line div {
            margin-bottom: 2pt;
        }
        .footer-banner {
            position: fixed;
            bottom: -14mm;
            left: -6mm;
            right: -6mm;
            text-align: center;
        }
        .footer-banner img {
            width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
    <?php if($pieDataUri): ?>
        <div class="footer-banner">
            <img src="<?php echo e($pieDataUri); ?>" alt="Secretaría de Seguridad">
        </div>
    <?php endif; ?>

    <?php if($encabezadoDataUri): ?>
        <div class="header-logo">
            <img src="<?php echo e($encabezadoDataUri); ?>" alt="Gobierno de la República de Honduras - Secretaría de Seguridad">
        </div>
    <?php endif; ?>

    <div class="doc-title">
        COMPROBANTE DE ENTREGA DE INSTRUMENTO PARA ABASTECIMIENTO DE<br>
        COMBUSTIBLE
    </div>

    <p class="doc-number">
        <strong>Número de Documento:</strong> <?php echo e($acta->folio); ?>

    </p>

    <p class="intro">
        La presente tiene como finalidad formalizar la entrega de un instrumento para el abastecimiento tecnificado de
        combustible, registrado en Sistema Integrado de Gestión (SIG) con número de equipo
        <strong><?php echo e($acta->numero_equipo ?: ($acta->vehicle->numero_equipo ?? '—')); ?></strong>.
        A continuación, se detalla la información correspondiente:
    </p>

    <div class="section-heading">I. Datos del vehículo:</div>
    <table class="layout">
        <tbody>
            <tr>
                <td class="col-left">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td class="lbl">Marca:</td>
                                <td class="val"><?php echo e($acta->veh_marca ?: ($acta->vehicle->marca ?? '')); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Modelo:</td>
                                <td class="val"><?php echo e($acta->veh_modelo ?: ($acta->vehicle->modelo ?? '')); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">VIN/Chasis:</td>
                                <td class="val"><?php echo e($acta->veh_vin ?: ($acta->vehicle->chasis ?? '')); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Motor:</td>
                                <td class="val"><?php echo e($acta->veh_motor ?: ($acta->vehicle->motor ?? '')); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Registro/Placa:</td>
                                <td class="val"><?php echo e($acta->veh_placa ?: ($acta->vehicle->placa ?? '')); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Tipo de Combustible:</td>
                                <td class="val"><?php echo e($acta->veh_tipo_combustible ?: ''); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Unidad de Asignación:</td>
                                <td class="val"><?php echo e($acta->unidad_asignacion ?: ''); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td class="col-right">
                    <table class="img-box">
                        <tbody>
                            <tr>
                                <td>
                                    <div class="img-box-title">IMAGEN FRONTAL DE LA TARJETA:</div>
                                    <div class="img-box-content">
                                        <?php if($tarjetaDataUri): ?>
                                            <img src="<?php echo e($tarjetaDataUri); ?>" alt="Imagen frontal de la tarjeta">
                                        <?php else: ?>
                                            <div class="img-placeholder">Sin imagen cargada</div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">II. Datos del instrumento de abastecimiento de combustible</div>
    <table class="layout">
        <tbody>
            <tr>
                <td class="col-left">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td class="lbl">Tipo:</td>
                                <td class="val"><?php echo e($acta->tipo_instrumento ?: 'TARJETA RFID'); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Número de instrumento:</td>
                                <td class="val"><?php echo e($acta->numero_instrumento ?: ''); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Odómetro inicial:</td>
                                <td class="val"><?php echo e($acta->odometro_inicial !== null ? number_format($acta->odometro_inicial) : ''); ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="section-heading" style="margin-top: 10pt;">III. Datos del receptor de la tarjeta:</div>
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td class="lbl">DNI:</td>
                                <td class="val"><?php echo e($acta->recibe_identidad ?: ''); ?></td>
                            </tr>
                            <tr>
                                <td class="lbl">Nombre Completo:</td>
                                <td class="val"><?php echo e($acta->recibe_nombre ?: ''); ?></td>
                            </tr>
                            <tr class="firma-row">
                                <td class="lbl">Firma:</td>
                                <td class="val"></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td class="col-right" style="vertical-align: middle;">
                    <table class="img-box">
                        <tbody>
                            <tr>
                                <td style="height: 155pt;">
                                    <div class="img-box-title">IMAGEN FRONTAL DEL DNI DEL RECEPTOR DE TARJETA:</div>
                                    <div class="img-box-content">
                                        <?php if($dniDataUri): ?>
                                            <img src="<?php echo e($dniDataUri); ?>" alt="Imagen frontal del DNI" style="max-height: 132pt;">
                                        <?php else: ?>
                                            <div class="img-placeholder">Sin imagen cargada</div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="meta-line">
        <div>
            <strong>Generado por:</strong> <?php echo e($acta->registradoPor->name ?? $acta->entrega_nombre ?? 'Sistema SIG'); ?>

            &nbsp;&nbsp;<?php echo e(($acta->created_at ?? now())->copy()->timezone('America/Tegucigalpa')->format('d/m/Y H:i')); ?>

        </div>
        <div><strong>Original:</strong> Archivo SIG</div>
        <div><strong>CC:</strong> Receptor</div>
    </div>
  </body>
</html>
<?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/actas/pdf.blade.php ENDPATH**/ ?>