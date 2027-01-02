{{-- New Format Customer Payment Ledger Sheet (Shared by View & Browsershot Print) --}}
@php
    $headerHtml = $doc['header_html'] ?? '';
    $wmLogo = $doc['watermark_logo'] ?? null;
    $canEditVouchers = !empty($doc['can_edit_vouchers']);
    $prop = $doc['property'] ?? [];
    $cust = $doc['customer'] ?? [];
    $agree = $doc['agreement'] ?? [];
    $hierarchy = $doc['hierarchy'] ?? [];
    $ledgerRows = $doc['ledger_rows'] ?? [];
    $summary = $doc['ledger_summary'] ?? [];

    $minLedgerRows = 11;
    $blankRowsCount = max(0, $minLedgerRows - count($ledgerRows));
@endphp

<div class="cp-doc-bundle">
    <div class="cp-a4-sheet">

        {{-- Soft Centered Company Watermark --}}
        @if ($wmLogo)
            <div class="cp-watermark">
                <img src="{{ $wmLogo }}" alt="Company Watermark">
            </div>
        @endif

        <div class="cp-sheet-inner">

            {{-- 1. COMPANY PRINT HEADER COMPONENT --}}
            <div class="cp-header-slot">
                {!! $headerHtml !!}
            </div>

            {{-- 2. SUB-HEADER BAR: CUSTOMER ID (LEFT) + PROJECT DETAILS (RIGHT) --}}
            <div class="cp-top-id-bar">
                <div class="cp-top-id-group">
                    <span class="cp-top-id-lbl">Customer ID</span>
                    <div class="cp-top-id-box">{{ $cust['code'] ?? '-' }}</div>
                </div>
                <div class="cp-top-id-group cp-top-proj-group">
                    <span class="cp-top-id-lbl">Project Details</span>
                    <div class="cp-top-id-box">{{ $prop['project_details'] ?? '-' }}</div>
                </div>
            </div>

            {{-- 3. ROW 1 & ROW 2: 5-COLUMN PROPERTY MATRIX --}}
            <div class="cp-matrix-5">
                {{-- Row 1 --}}
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Booking ID / P.B. No.</div>
                    <div class="cp-cell-val cp-val-accent">{{ $prop['booking_id_pb'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Booking Branch</div>
                    <div class="cp-cell-val cp-val-bold">{{ $prop['booking_branch'] ?? 'HEAD OFFICE' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Booking Date</div>
                    <div class="cp-cell-val">{{ $prop['date_of_booking'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Project Name</div>
                    <div class="cp-cell-val cp-val-bold">{{ $prop['project_name'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Phase</div>
                    <div class="cp-cell-val cp-val-bold">{{ $prop['phase_name'] ?? '-' }}</div>
                </div>

                {{-- Row 2 --}}
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Unit / Plot Type</div>
                    <div class="cp-cell-val cp-val-bold">{{ $prop['unit_plot_type'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Unit / Plot No.</div>
                    <div class="cp-cell-val cp-val-accent">{{ $prop['unit_plot_no'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Plot Category</div>
                    <div class="cp-cell-val">{{ $prop['plot_category'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Facing Direction</div>
                    <div class="cp-cell-val cp-val-bold">{{ $prop['facing_direction'] ?? '-' }}</div>
                </div>
                <div class="cp-cell">
                    <div class="cp-cell-lbl">Dimension (L&times;W)</div>
                    <div class="cp-cell-val">{{ $prop['dimension'] ?? '-' }}</div>
                </div>
            </div>

            {{-- 4. MIDDLE SPLIT: LEFT (AREA ROW 3 + CUSTOMER INFORMATION) | RIGHT (BOOKING DETAILS RAIL) --}}
            <div class="cp-middle-split">
                {{-- Left Column (80%) --}}
                <div class="cp-left-col">
                    {{-- Row 3: 4 Area Boxes --}}
                    <div class="cp-area-row-4">
                        <div class="cp-cell">
                            <div class="cp-cell-lbl">Total Plot Area (Sq.Ft.)</div>
                            <div class="cp-cell-val cp-val-bold">{{ $prop['total_plot_area'] ?? '-' }}</div>
                        </div>
                        <div class="cp-cell">
                            <div class="cp-cell-lbl">Carpet Area (Sq.Ft.)</div>
                            <div class="cp-cell-val">{{ $prop['carpet_area'] ?? '-' }}</div>
                        </div>
                        <div class="cp-cell">
                            <div class="cp-cell-lbl">Built Up Area (Sq.Ft.)</div>
                            <div class="cp-cell-val">{{ $prop['builtup_area'] ?? '-' }}</div>
                        </div>
                        <div class="cp-cell">
                            <div class="cp-cell-lbl">Super Built Up Area (Sq.Ft.)</div>
                            <div class="cp-cell-val">{{ $prop['super_builtup'] ?? '-' }}</div>
                        </div>
                    </div>

                    {{-- Customer Information Card --}}
                    <div class="cp-customer-card">
                        <div class="cp-cust-card-hdr">CUSTOMER INFORMATION</div>

                        <div class="cp-cust-card-body">
                            <div class="cp-info-line cp-line-1">
                                <span class="cp-lbl">Customer Name &amp; ID :</span>
                                <span class="cp-val cp-val-lg">
                                    {{ $cust['name'] ?? '-' }}
                                    @if (!empty($cust['code']) && $cust['code'] !== '-')
                                        ({{ $cust['code'] }})
                                    @endif
                                </span>
                            </div>

                            <div class="cp-info-line cp-line-1">
                                <span class="cp-lbl">Father's / Husband Name :</span>
                                <span class="cp-val">
                                    @if (!empty($cust['guardian_name']) && $cust['guardian_name'] !== '-')
                                        {{ $cust['guardian_label'] ?? 'S/o' }} {{ $cust['guardian_name'] }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>

                            <div class="cp-info-line cp-line-3">
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Date of Birth :</span>
                                    <span class="cp-val">{{ $cust['dob'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Mob. :</span>
                                    <span class="cp-val">{{ $cust['mobile'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Alt. Mob. :</span>
                                    <span class="cp-val">{{ $cust['alt_mobile'] ?? '-' }}</span>
                                </div>
                            </div>

                            {{-- Dynamic Communication Address Label :- Value Pairs --}}
                            @if (!empty($cust['address_pairs']))
                                <div class="cp-address-box">
                                    @foreach ($cust['address_pairs'] as $addr)
                                        <div class="cp-addr-item">
                                            <span class="cp-addr-lbl">{{ $addr['label'] }} :</span>
                                            <span class="cp-addr-val">{{ $addr['value'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="cp-info-line cp-line-1">
                                    <span class="cp-lbl">Address :</span>
                                    <span class="cp-val">{{ $cust['raw_address'] ?? '-' }}</span>
                                </div>
                            @endif

                            <div class="cp-info-line cp-line-3">
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Agreement No. :</span>
                                    <span class="cp-val">{{ $agree['agreement_no'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Agreement Date :</span>
                                    <span class="cp-val">{{ $agree['agreement_date'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Khata No. :</span>
                                    <span class="cp-val">{{ $agree['khata_no'] ?? '-' }}</span>
                                </div>
                            </div>

                            <div class="cp-info-line cp-line-3">
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Khesra No. :</span>
                                    <span class="cp-val">{{ $agree['khesra_no'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Rakwa :</span>
                                    <span class="cp-val">{{ $agree['rakwa'] ?? '-' }}</span>
                                </div>
                                <div class="cp-field-pair">
                                    <span class="cp-lbl">Dispatch Date :</span>
                                    <span class="cp-val">{{ $agree['dispatch_date'] ?? '-' }}</span>
                                </div>
                            </div>

                            <div class="cp-info-line cp-line-1 cp-no-border">
                                <span class="cp-lbl">Remarks :</span>
                                <span class="cp-val">{{ $agree['remarks'] ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column (20%): BOOKING DETAILS RAIL --}}
                <div class="cp-right-rail">
                    <div class="cp-rail-banner">BOOKING DETAILS</div>

                    <div class="cp-rail-box">
                        <div class="cp-rail-lbl">Final Rate (Sq.Ft.)</div>
                        <div class="cp-rail-val cp-val-bold">
                            {{ ($prop['final_rate'] ?? '-') !== '-' ? '₹' . $prop['final_rate'] : '-' }}
                        </div>
                    </div>

                    <div class="cp-rail-box cp-rail-highlight">
                        <div class="cp-rail-lbl">Cost of Unit</div>
                        <div class="cp-rail-val cp-val-cost">
                            {{ ($prop['cost_of_unit'] ?? '-') !== '-' ? '₹' . $prop['cost_of_unit'] : '-' }}
                        </div>
                    </div>

                    <div class="cp-rail-box">
                        <div class="cp-rail-lbl">Total Value</div>
                        <div class="cp-rail-val">{{ $prop['total_value'] ?? '-' }}</div>
                    </div>

                    <div class="cp-rail-box">
                        <div class="cp-rail-lbl">Registry Date</div>
                        <div class="cp-rail-val">{{ $agree['date_of_registry'] ?? '-' }}</div>
                    </div>

                    <div class="cp-rail-box">
                        <div class="cp-rail-lbl">Deed No.</div>
                        <div class="cp-rail-val">{{ $agree['deed_no'] ?? '-' }}</div>
                    </div>

                    <div class="cp-rail-box">
                        <div class="cp-rail-lbl">Link Deed No.</div>
                        <div class="cp-rail-val">{{ $agree['link_deed_no'] ?? '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- 5. 11-COLUMN DESIGNATION HIERARCHY STRIP (S.E. TO M.D.) --}}
            <table class="cp-hierarchy-table">
                <thead>
                    <tr>
                        @foreach ($hierarchy as $hCol)
                            <th>{{ $hCol['code'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @foreach ($hierarchy as $hCol)
                            <td>
                                @if (!empty($hCol['members']))
                                    @foreach ($hCol['members'] as $mIdx => $mem)
                                        @if ($mIdx > 0)
                                            <div class="cp-hier-sep"></div>
                                        @endif
                                        <div class="cp-hier-name">{{ $mem['name'] }}</div>
                                        <div class="cp-hier-id">{{ $mem['member_id'] }}</div>
                                    @endforeach
                                @else
                                    <span class="cp-hier-empty">-</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>

            {{-- 6. CUSTOMER PAYMENT DETAILS SECTION BANNER --}}
            <div class="cp-ledger-banner-wrap">
                <span class="cp-ledger-banner">CUSTOMER PAYMENT DETAILS</span>
            </div>

            {{-- 7. 8-COLUMN PAYMENT LEDGER TABLE --}}
            <table class="cp-ledger-table">
                <thead>
                    <tr>
                        <th style="width: 10%;">Receipt<br>Date</th>
                        <th style="width: 10%;">Receipt<br>No.</th>
                        <th style="width: 11%;">Mode<br>Cash/Bank</th>
                        <th style="width: 18%;">Transaction No./<br>Cheque No.</th>
                        <th style="width: 12%;">Credit<br>Amount</th>
                        <th style="width: 11%;">Debit<br>Amount</th>
                        <th style="width: 13%;">Balance<br>Amount</th>
                        <th style="width: 15%;">Verified<br>By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ledgerRows as $row)
                        @if (($row['entry_type'] ?? '') === 'penalty')
                            <tr class="cp-row-penalty">
                                <td class="cp-tc cp-penalty-val">{{ $row['date'] }}</td>
                                <td colspan="5" class="cp-tc cp-penalty-val">
                                    {{ $row['penalty_text'] ?? 'Adding Penalty' }}
                                </td>
                                <td class="cp-tr cp-penalty-val">₹{{ $row['balance_fmt'] ?? '0' }}</td>
                                <td class="cp-tc cp-penalty-val">Penalty</td>
                            </tr>
                        @else
                            <tr class="{{ ($row['entry_type'] ?? '') === 'debit' ? 'cp-row-debit' : '' }}">
                                <td class="cp-tc">{{ $row['date'] }}</td>
                                <td class="cp-tc cp-fw-600">
                                    @if ($canEditVouchers && !empty($row['voucher_id']))
                                        <a href="javascript:void(0)"
                                            class="cp-voucher-edit-link {{ ($row['entry_type'] ?? '') === 'debit' ? 'cp-link-dv' : 'cp-link-rv' }}"
                                            data-voucher-type="{{ $row['entry_type'] }}"
                                            data-voucher-id="{{ $row['voucher_id'] }}"
                                            title="Click to edit {{ ($row['entry_type'] ?? '') === 'debit' ? 'Debit Voucher' : 'Receipt Voucher' }}">
                                            {{ ($row['entry_type'] ?? '') === 'debit' ? 'DV-' : '' }}{{ $row['receipt_no'] }}
                                        </a>
                                    @else
                                        {{ ($row['entry_type'] ?? '') === 'debit' ? 'DV-' : '' }}{{ $row['receipt_no'] }}
                                    @endif
                                </td>
                                <td class="cp-tc">{{ $row['mode_text'] ?? '-' }}</td>
                                <td class="cp-tc cp-tx-cell">{{ $row['tx_no'] ?? '-' }}</td>
                                <td class="cp-tr cp-credit-val">
                                    {{ !empty($row['credit_fmt']) ? '₹' . $row['credit_fmt'] : '' }}
                                </td>
                                <td class="cp-tr cp-debit-val">
                                    {{ !empty($row['debit_fmt']) ? '₹' . $row['debit_fmt'] : '' }}
                                </td>
                                <td class="cp-tr cp-bal-val">₹{{ $row['balance_fmt'] ?? '0' }}</td>
                                <td class="cp-tc cp-verified-cell">
                                    @if (!empty($row['verified_by_sig']))
                                        <img src="{{ $row['verified_by_sig'] }}" alt="Sign"
                                            class="cp-approver-sig-img">
                                    @endif
                                    <div class="cp-approver-name">{{ $row['verified_by_name'] ?? '-' }}</div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    @for ($i = 0; $i < $blankRowsCount; $i++)
                        <tr class="cp-blank-row">
                            <td>&nbsp;</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr class="cp-total-row">
                        <td colspan="4" class="cp-tr cp-total-lbl">TOTAL / NET DEPOSITED</td>
                        <td class="cp-tr cp-credit-val">₹{{ $summary['total_credit_fmt'] ?? '0' }}</td>
                        <td class="cp-tr cp-debit-val">₹{{ $summary['total_debit_fmt'] ?? '0' }}</td>
                        <td class="cp-tr cp-net-bal">₹{{ $summary['net_balance_fmt'] ?? '0' }}</td>
                        <td class="cp-tc cp-tx-count">{{ $summary['transaction_count'] ?? 0 }} Entries</td>
                    </tr>
                </tfoot>
            </table>

            {{-- 8. EXECUTIVE FINANCIAL SUMMARY FOOTER STRIP --}}
            <div class="cp-summary-strip">
                <div class="cp-sum-item">
                    <span class="cp-sum-lbl">Cost of Unit:</span>
                    <span
                        class="cp-sum-val">{{ ($prop['cost_of_unit'] ?? '-') !== '-' ? '₹' . $prop['cost_of_unit'] : '-' }}</span>
                </div>
                <div class="cp-sum-item">
                    <span class="cp-sum-lbl">Total Credited:</span>
                    <span class="cp-sum-val cp-text-green">₹{{ $summary['total_credit_fmt'] ?? '0' }}</span>
                </div>
                @if (!empty($summary['total_penalty_raw']) && $summary['total_penalty_raw'] > 0)
                    <div class="cp-sum-item">
                        <span class="cp-sum-lbl">Penalty Added:</span>
                        <span class="cp-sum-val cp-text-red">₹{{ $summary['total_penalty_fmt'] }}</span>
                    </div>
                @endif
                <div class="cp-sum-item">
                    <span class="cp-sum-lbl">Total Refunded (Debit):</span>
                    <span class="cp-sum-val cp-text-red">₹{{ $summary['total_debit_fmt'] ?? '0' }}</span>
                </div>
                <div class="cp-sum-item">
                    <span class="cp-sum-lbl">Net Deposited:</span>
                    <span class="cp-sum-val cp-text-navy">₹{{ $summary['net_balance_fmt'] ?? '0' }}</span>
                </div>
                <div class="cp-sum-item">
                    <span class="cp-sum-lbl">Balance Due:</span>
                    <span
                        class="cp-sum-val">{{ ($summary['due_against_cost'] ?? '-') !== '-' ? '₹' . $summary['due_against_cost'] : '-' }}</span>
                </div>
            </div>

        </div>
    </div>
</div>
