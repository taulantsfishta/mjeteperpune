<?php
$canModify = !empty($debtCanModify);
$selectedUserId = isset($debtSelectedUserId) ? (int)$debtSelectedUserId : (int)$this->session->userdata('id');
$clientId = (int)$client['id'];
?>
<style>
    .debt-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .debt-total {
        text-align: right;
    }

    .debt-total h2 {
        margin: 0;
        color: #d9534f;
    }

    .pagination-area {
        text-align: center;
        margin-top: 15px;
    }

    .pagination-area .page-info {
        display: inline-block;
        margin: 0 15px;
        font-weight: 600;
    }

    #transactionsContainer.loading {
        opacity: 0.5;
        pointer-events: none;
    }

    @media (max-width:767px) {
        .debt-total {
            text-align: left;
            margin-top: 10px;
        }
    }

    /* Largo shigjetat nga inputet numerike */
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>

<a class="btn btn-default"
    href="<?php echo base_url('admin/invoices/debt_invoices') . '?debt_user_id=' . $selectedUserId; ?>">
    <i class="fa fa-arrow-left"></i> Kthehu te klientët
</a>
<br><br>

<!-- KLIENTI / DETYRIMI TOTAL -->
<div class="row">
    <div class="col-md-12">
        <div class="white-box">
            <div class="debt-header">
                <div>
                    <h2 style="margin:0;">
                        <?php echo htmlspecialchars($client['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </h2>

                    <?php if (!empty($client['address'])): ?>
                        <div style="margin-top:5px;">
                            <i class="fa fa-map-marker"></i>
                            <?php echo htmlspecialchars($client['address'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($client['phone'])): ?>
                        <div style="margin-top:5px;">
                            <i class="fa fa-phone"></i>
                            <?php echo htmlspecialchars($client['phone'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="debt-total">
                    <small>DETYRIMI AKTUAL</small>
                    <h2><?php echo number_format((float)$total_debt, 2, '.', ','); ?> €</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<br>

<div class="row">
    <!-- SHTO TRANSAKSION: vetëm për detyrimet e administratorit të kyçur -->
    <?php if ($canModify): ?>
        <div class="col-md-4">
            <div class="white-box">
                <h4>Transaksion i ri</h4>

                <form method="post"
                    action="<?php echo base_url('admin/invoices/add_debt_transaction/' . $clientId); ?>">
                    <div class="form-group">
                        <label>Veprimi</label>
                        <select name="type" id="debtTransactionType" class="form-control" required>
                            <option value="debt">Shto detyrimin</option>
                            <option value="payment">Zbrit detyrimin / Pagesë</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Shuma</label>
                        <input
                            type="number"
                            name="amount"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Përshkrimi</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>

                    <button type="submit" id="saveDebtTransaction" class="btn btn-info btn-block">
                        <i class="fa fa-save"></i>
                        <span id="saveDebtTransactionText">Shto Detyrimin</span>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- HISTORIA -->
    <div class="<?php echo $canModify ? 'col-md-8' : 'col-md-12'; ?>">
        <div class="white-box">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:15px;">
                <h4 style="margin:0;">Historia e transaksioneve</h4>

                <!-- PRINTO: ruan administratorin e zgjedhur -->
                <form method="post"
                    action="<?php echo base_url('admin/invoices/print_debt') . '?debt_user_id=' . $selectedUserId; ?>"
                    target="_blank" style="margin:0;">
                    <input type="hidden" name="client_id" value="<?php echo $clientId; ?>">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-print"></i> PRINTO HISTORINË
                    </button>
                </form>
            </div>

            <!-- AJAX ndryshon vetëm këtë DIV -->
            <div id="transactionsContainer">
                <?php
                $this->load->view('admin/debt-transactions-table', [
                    'transactions'       => $transactions,
                    'page'               => 1,
                    'per_page'           => $per_page,
                    'total_transactions' => $total_transactions
                ]);
                ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Ndrysho ngjyren dhe tekstin e butonit sipas veprimit
    $('#debtTransactionType').on('change', function() {
        var saveButton = $('#saveDebtTransaction');
        var saveButtonText = $('#saveDebtTransactionText');

        saveButton.removeClass('btn-info btn-success');

        if ($(this).val() === 'debt') {
            saveButton.addClass('btn-info');
            saveButtonText.text('Shto Detyrimin');
        } else {
            saveButton.addClass('btn-success');
            saveButtonText.text('Zbrit Detyrimin');
        }
    }).trigger('change');
    $(document).ready(function() {
        $(document).on('click', '.debt-page-btn', function() {
            var page = $(this).data('page');
            if ($(this).prop('disabled') || !page || page < 1) return;

            $('#transactionsContainer').addClass('loading');

            $.ajax({
                url: <?php echo json_encode(base_url('admin/invoices/debt_transactions_ajax/' . $clientId)); ?>,
                type: 'GET',
                data: {
                    page: page,
                    debt_user_id: <?php echo $selectedUserId; ?>
                },
                success: function(response) {
                    $('#transactionsContainer').html(response).removeClass('loading');
                },
                error: function() {
                    $('#transactionsContainer').removeClass('loading');
                    alert('Ndodhi një gabim gjatë ngarkimit të transaksioneve.');
                }
            });
        });
    });

    // Ndal ndryshimin e shumes me rroten e mausit
    document.querySelectorAll('input[name="amount"]').forEach(input => {
        input.addEventListener('wheel', function(e) {
            e.preventDefault();
        }, {
            passive: false
        });
    });
</script>