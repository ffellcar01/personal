<?php
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';

// Verificar permisos
if (!$user->rights->vendedores->comision->read) {
    accessforbidden();
}

llxHeader('', 'Calcular Comisiones');

// Capturar valores si existen
$fecha_inicio = isset($_GET['fecha_inicio']) ? dol_escape_htmltag($_GET['fecha_inicio']) : '';
$fecha_fin = isset($_GET['fecha_fin']) ? dol_escape_htmltag($_GET['fecha_fin']) : '';
$comercial_id = isset($_GET['comercial_id']) ? (int) $_GET['comercial_id'] : 0;

// Formulario
print '<h2>Calcular Comisiones</h2>';
print '<form method="GET" action="'.$_SERVER["PHP_SELF"].'">';
print '<table class="noborder">';
print '<tr><td class="titlefield">Desde:</td><td><input type="date" name="fecha_inicio" value="'.$fecha_inicio.'" required></td></tr>';
print '<tr><td class="titlefield">Hasta:</td><td><input type="date" name="fecha_fin" value="'.$fecha_fin.'" required></td></tr>';

// Campo select para comercial (solo Sofia y Ondina)
print '<tr><td class="titlefield">Comercial:</td><td><select name="comercial_id">';
print '<option value="0" '.($comercial_id == 0 ? 'selected' : '').'>-- Todos --</option>';
print '<option value="2" '.($comercial_id == 2 ? 'selected' : '').'>SOFIA FELLER</option>';
print '<option value="3" '.($comercial_id == 3 ? 'selected' : '').'>ONDINA CARTAMAN</option>';
print '</select></td></tr>';

print '<tr><td colspan="2" class="center"><input type="submit" class="button" value="Calcular Comision"></td></tr>';
print '</table>';
print '</form>';

// Si hay fechas válidas
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin)) {
        // Convertir fechas a timestamp
        $fecha_inicio_sql = $db->idate(dol_mktime(0, 0, 0, substr($fecha_inicio, 5, 2), substr($fecha_inicio, 8, 2), substr($fecha_inicio, 0, 4)));
        $fecha_fin_sql = $db->idate(dol_mktime(23, 59, 59, substr($fecha_fin, 5, 2), substr($fecha_fin, 8, 2), substr($fecha_fin, 0, 4)));

        // Consulta SQL con filtro por comercial
        $sql = "SELECT p.rowid AS pago_id, p.ref AS pago_ref, p.datep AS fecha_pago, p.amount,
                       s.rowid AS cliente_id, s.nom AS cliente,
                       u.rowid AS comercial_id,
                       ".($db->type == 'pgsql' ? "u.firstname || ' ' || u.lastname" : "CONCAT(u.firstname, ' ', u.lastname)")." AS comercial
                FROM ".MAIN_DB_PREFIX."paiement AS p
                LEFT JOIN ".MAIN_DB_PREFIX."paiement_facture AS pf ON pf.fk_paiement = p.rowid
                LEFT JOIN ".MAIN_DB_PREFIX."facture AS f ON f.rowid = pf.fk_facture
                LEFT JOIN ".MAIN_DB_PREFIX."societe AS s ON s.rowid = f.fk_soc
                LEFT JOIN ".MAIN_DB_PREFIX."societe_commerciaux AS sc ON sc.fk_soc = s.rowid
                LEFT JOIN ".MAIN_DB_PREFIX."user AS u ON u.rowid = sc.fk_user
                WHERE p.datep BETWEEN '".$fecha_inicio_sql."' AND '".$fecha_fin_sql."'";

        // Si se seleccionó un comercial, agregar condición
        if ($comercial_id > 0) {
            $sql .= " AND u.rowid = ".$comercial_id;
        }

        $sql .= " ORDER BY p.datep DESC";

        $resql = $db->query($sql);
        if ($resql) {
            $num = $db->num_rows($resql);
            if ($num > 0) {
                $total_monto = 0;
                $total_comision = 0;

                print '<br><table class="liste">';
                print '<tr class="liste_titre"><th>Fecha</th><th>Referencia Pago</th><th>Cliente</th><th>Monto</th><th>Comisión (2%)</th><th>Comercial</th></tr>';
                while ($obj = $db->fetch_object($resql)) {
                    // Links
                    $link_pago = '<a href="'.DOL_URL_ROOT.'/compta/paiement/card.php?id='.$obj->pago_id.'">'.dol_escape_htmltag($obj->pago_ref).'</a>';
                    $link_cliente = '<a href="'.DOL_URL_ROOT.'/societe/card.php?id='.$obj->cliente_id.'">'.dol_escape_htmltag($obj->cliente).'</a>';
                    $link_comercial = $obj->comercial_id ? '<a href="'.DOL_URL_ROOT.'/user/card.php?id='.$obj->comercial_id.'">'.dol_escape_htmltag($obj->comercial).'</a>' : 'Sin asignar';

                    // Calcular comisión (2%)
                    $comision = $obj->amount * 0.02;

                    // Acumular totales
                    $total_monto += $obj->amount;
                    $total_comision += $comision;

                    print '<tr>';
                    print '<td>'.dol_print_date($db->jdate($obj->fecha_pago), 'day').'</td>';
                    print '<td>'.$link_pago.'</td>';
                    print '<td>'.$link_cliente.'</td>';
                    print '<td>'.price($obj->amount).'</td>';
                    print '<td>'.price($comision).'</td>';
                    print '<td>'.$link_comercial.'</td>';
                    print '</tr>';
                }

                // Fila de totales
                print '<tr class="liste_total">';
                print '<td colspan="3" class="right"><strong>Total:</strong></td>';
                print '<td><strong>'.price($total_monto).'</strong></td>';
                print '<td><strong>'.price($total_comision).'</strong></td>';
                print '<td></td>';
                print '</tr>';

                print '</table>';
            } else {
                print '<div class="info">No se encontraron pagos en el rango seleccionado.</div>';
            }
        } else {
            print '<div class="error">Error en la consulta: '.$db->lasterror().'</div>';
        }
    } else {
        print '<div class="error">Formato de fecha inválido.</div>';
    }
}

llxFooter();
?>
