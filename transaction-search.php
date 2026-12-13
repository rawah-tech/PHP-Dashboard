<?php
include('security.php');
include('include/header.php');
include('include/navbar.php');

?>




<!-- [ Main Content ] start -->
<div class="pcoded-main-container">
    <div class="pcoded-wrapper">
        <div class="pcoded-content">
            <div class="pcoded-inner-content">
                <!-- [ breadcrumb ] start -->
                
                
                <!-- [ breadcrumb ] end -->
                <div class="main-body">
                    <div class="page-wrapper">
                        <!-- [ Main Content ] start -->
                        <div class="row">
                            
                           

                            <!-- [ Hover-table ] start -->
                            <div class="col-xl-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Search Results</h5>
                                        <!-- <span class="d-block m-t-5">use class <code>table-hover</code> inside table element</span> -->
                                    </div>
                                    
                                    <div class="card-block table-border-style">
                                        <div class="table-responsive">
                                        <?php
                                                if (isset($_POST['SearchBtn'])) {
                                                    dashboard_verify_csrf();
                                                    $StartDate = $_POST['StartDate'] ?? '';
                                                    $EndDate = $_POST['EndDate'] ?? '';
                                                    $start = DateTimeImmutable::createFromFormat('!Y-m-d', is_string($StartDate) ? $StartDate : '');
                                                    $end = DateTimeImmutable::createFromFormat('!Y-m-d', is_string($EndDate) ? $EndDate : '');
                                                    if (!$start || !$end || $start->format('Y-m-d') !== $StartDate || $end->format('Y-m-d') !== $EndDate || $start > $end) {
                                                        http_response_code(400);
                                                        exit('Invalid date range.');
                                                    }
                                                    $query = "SELECT *
                                                    FROM transaction
                                                    WHERE date BETWEEN ? AND ?
                                                     
                                                     ";
                                                    $stmt = $connection->prepare($query);
                                                    $stmt->bind_param('ss', $StartDate, $EndDate);
                                                    $stmt->execute();
                                                    $query_run = $stmt->get_result();
                                                ?>
                                            <table class="table table-hover"  id="myTable">
                                                <thead>

                                                    <tr>
                                                        <th>id</th>
                                                        <th>client id</th>
                                                        <th>terminal id</th>
                                                        <th>tran date time</th>
                                                        <th>date</th>
                                                        <th>time</th>
                                                        <th>tran amount</th>
                                                        <th>tran fee</th>
                                                        <th>reference number</th>
                                                        <th>response status</th>
                                                        <th>service name</th>
                                                        <th>user</th>
                                                        <th>system trace audit number</th>
                                                        <th>p_an</th>
                                                        <th>mobile no</th>
                                                        <th>exp date</th>
                                                        <th>tran currency code</th>
                                                        <th>additional amount</th>
                                                        <th>payee id</th>
                                                        <th>personal payment info</th>
                                                        <th>to card</th>
                                                        <th>to account</th>
                                                        <th>cash back amount</th>
                                                        <th>response code</th>
                                                        <th>additional data</th>
                                                        <th>payees count</th>
                                                        <th>working key</th>
                                                        <th>service id</th>
                                                        <th>phone number</th>
                                                        <th>phone</th>
                                                        <th>approval code</th>
                                                    </tr>

                                                </thead>
                                                <tbody>
                                                <?php
                                                        if (mysqli_num_rows($query_run) > 0) {
                                                            while ($row = mysqli_fetch_assoc($query_run)) {
                                                        ?>
                                                            <tr>
                                                                <td scope="row"><?php echo htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['client_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['terminal_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['tran_date_time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['tran_amount'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['tran_fee'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['reference_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['response_status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['service_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['user'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['system_trace_audit_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['p_an'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['mobile_no'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['exp_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['tran_currency_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['additional_amount'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['payee_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['personal_payment_info'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['to_card'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['to_account'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['cash_back_amount'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['response_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['additional_data'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['payees_count'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['working_key'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['service_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['phone_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td><?php echo htmlspecialchars((string) $row['approval_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                            </tr>
                                                            <?php
                                                            }
                                                        } else {
                                                            echo "No Record Found";
                                                        }
                                                    }
                                                    ?>

                                                </tbody>
                                            </table>
                                          
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- [ Hover-table ] end -->



                            <?php
                            include('include/script.php');

                            include('include/footer.php');
                            ?>

<script>
     function myFunction() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("myInput");
        filter = input.value.toUpperCase();
        table = document.getElementById("myTable");
        tr = table.getElementsByTagName("tr");
        for (i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[1];
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    } 
</script>