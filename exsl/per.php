<?php
require_once __DIR__ . '/../security.php';
dashboard_require_admin();
$sql = "SELECT terminal_id,COUNT(id) as countid,SUM(tran_amount) as sumamount,SUM(tran_fee) as sumfee
FROM transaction
GROUP BY terminal_id";

$result = mysqli_query($connection, $sql);
$output ='<table>
<tr>
<th>Terminal ID</th>
<th>Total Count</th>
<th>Total Amount</th>

<th>Total fee</th>
</tr>';
while ($excel = mysqli_fetch_assoc($result)) 
{
    $output.='<tr>
    <th align = "center">'.htmlspecialchars((string) $excel['terminal_id'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['countid'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['sumamount'], ENT_QUOTES, 'UTF-8').'</th>
                                                                    <th align = "center">'.htmlspecialchars((string) $excel['sumfee'], ENT_QUOTES, 'UTF-8').'</th>
    
    
    </tr>';
}
$output.='</table>';
header('Content-Type:aplication/xls');
header('Content-Disposition:attachment;filename=excel.xls');
echo $output;
?>