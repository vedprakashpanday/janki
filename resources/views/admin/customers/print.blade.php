<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Print Report</title>
    <!-- Bootstrap CSS for easy table styling -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        body { background-color: #fff; font-family: Arial, sans-serif; color: #000; }
        .table-print th, .table-print td {
            border: 1px solid #000 !important;
            padding: 6px 8px;
            font-size: 12px;
            vertical-align: middle;
        }
        .table-print th { background-color: #f1f5f9 !important; font-weight: bold; }
        
        @media print {
            @page { size: landscape; margin: 10mm; } /* Wide table ke liye landscape mode */
            .d-print-none { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }

        #loader { margin-top: 100px; }
    </style>
</head>
<body>

    <!-- 🔥 LOADING STATE (Jab tak API se data aaye) 🔥 -->
    <div id="loader" class="text-center d-print-none">
        <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
        <h4 class="fw-bold text-secondary">Generating Report... Please Wait</h4>
    </div>

    <!-- 🔥 MAIN PRINT AREA 🔥 -->
    <div id="printArea" style="display: none;">
        
        <!-- Aapka Custom Header Component -->
        <x-print-header />

        <div class="text-center mb-3 mt-2">
            <h5 class="fw-bold text-uppercase" style="text-decoration: underline;">Customer Directory Report</h5>
            <small id="reportMeta" class="fw-bold"></small>
        </div>

        <table class="table table-print w-100" id="printTable">
            <thead>
                <tr>
                    <th style="width: 5%;">Sl No.</th>
                    <th style="width: 20%;">Customer Name</th>
                    <th style="width: 15%;">Customer ID</th>
                    <th style="width: 15%;">Customer Code</th>
                    <th style="width: 18%;">Team Head</th>
                    <th style="width: 17%;">Associate Member</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <!-- JS yahan dynamically rows inject karega -->
            </tbody>
        </table>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // URL se parameters extract karna
            const urlParams = new URLSearchParams(window.location.search);
            const token = urlParams.get('token');
            const apiUrl = urlParams.get('api') || '/api/v1/customers/directory'; 
            const search = urlParams.get('search') || '';

            if (!token) {
                $('#loader').html('<h4 class="text-danger"><i class="fas fa-exclamation-triangle"></i> Unauthorized! Token is missing.</h4>');
                return;
            }

            if (search) {
                $('#reportMeta').text('(Filtered Results for: "' + search + '")');
            }

            // AJAX Call to fetch all data without pagination (length: -1)
            $.ajax({
                url: apiUrl,
                type: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                data: {
                    length: -1, // DataTables Server-side parameter to get ALL records
                    start: 0,
                    'search[value]': search
                },
               success: function(res) {
                    let rows = '';
                    if (res.data && res.data.length > 0) {
                        
                        // 🔥 NAYA: Customer Code ke hisaab se Ascending Sort (1, 2, 3... 10, 11) 🔥
                        res.data.sort((a, b) => {
                            let codeA = a.customer_code || '';
                            let codeB = b.customer_code || '';
                            // numeric: true ensure karega ki 02 aur 10 ke beech alphabetic nahi balki number wali sorting ho
                            return codeA.localeCompare(codeB, undefined, { numeric: true, sensitivity: 'base' });
                        });

                        res.data.forEach((d, index) => {
                            
                            // Exactly wahi columns jo aapne list kiye hain
                            let slNo = index + 1;
                            let custName = d.customer_name || '-';
                            let custId = d.customer_id || '-';
                            let custCode = d.customer_code || '-';
                            
                          let thName = d.team_head_member ? d.team_head_member.member_name : '';
                            let thId = d.team_head || '';
                            let teamHead = (thName && thId) ? `${thName} (${thId})` : (thName || thId || '-');
                            
                            // Associate Member parsing - Name (ID)
                            let assocName = d.associate_member ? d.associate_member.member_name : '';
                            let assocId = d.member_id || '';
                            let associate = (assocName && assocId) ? `${assocName} (${assocId})` : (assocName || assocId || '-');
                            // Status formatting
                            let status = (d.status || '').toUpperCase();
                            
                            rows += `<tr>
                                <td class="text-center">${slNo}</td>
                                <td><strong>${custName}</strong></td>
                                <td>${custId}</td>
                                <td>${custCode}</td>
                                <td>${teamHead}</td>
                                <td>${associate}</td>
                                <td><strong>${status}</strong></td>
                            </tr>`;
                        });
                    } else {
                        rows = `<tr><td colspan="7" class="text-center text-danger fw-bold py-4">No Customer Data Found!</td></tr>`;
                    }

                    // Table me data fill karna
                    $('#printTable tbody').html(rows);

                    // Loader hatana aur Table dikhana
                    $('#loader').hide();
                    $('#printArea').show();

                    // DOM render hone ka wait karke automatically print dialog open karna
                    setTimeout(function() {
                        window.print();
                    }, 500);
                },
                error: function(err) {
                    $('#loader').html('<h4 class="text-danger"><i class="fas fa-times-circle"></i> Failed to fetch data. Please close this tab and try again.</h4>');
                }
            });
        });
    </script>
</body>
</html>