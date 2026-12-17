{{-- Exact 5-Page A4 Sale Agreement Document (Shared by View, Finalize Template & Browsershot Print) --}}
@php
    $agreeNo = $doc['agreement_no'] ?? '';
    $agreeDate = $doc['agreement_date'] ?? '';
    $wmLogo = $doc['watermark_logo'] ?? null;
    $comp = $doc['company'] ?? [];
    $sigs = $doc['signatories'] ?? [];
    $cust = $doc['customer'] ?? [];
    $prop = $doc['property'] ?? [];
    $pay = $doc['payments'] ?? [];
    $bounds = $prop['boundaries'] ?? ['north' => 'N/A', 'south' => 'N/A', 'east' => 'N/A', 'west' => 'N/A'];
@endphp

<div class="agreement-doc-bundle">

    {{-- ==================== PAGE 1 OF 5 (₹100 NOTARY STAMP PAPER) ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left"><span data-ag-field="agreement_no">{{ $agreeNo }}</span></div>
            <div class="a4-header-right">Page 1 of 5</div>
        </div>

        <div class="a4-content page-1-content">
            {{-- ₹100 Notary Stamp Paper Top Empty Space --}}
            <div class="notary-stamp-gap"></div>

            <div class="agreement-main-title">AGREEMENT FOR SALE OF <span
                    data-ag-field="property_type_name">{{ $prop['property_type_name'] ?? 'PLOT & VILLA' }}</span></div>

            <p class="ag-para-center ag-p1-intro">
                This deed of Sale Agreement is made and executed on this the <strong><span
                        data-ag-field="agreement_date">{{ $agreeDate }}</span></strong> day of<br>
                by and between:
            </p>

            <p class="ag-para-left ag-first-indent">
                <strong>M/s. <span data-ag-field="company_name">{{ $comp['name'] ?? '' }}</span></strong>, <strong>CIN:
                    <span data-ag-field="company_cin_no">{{ $comp['cin_no'] ?? '' }}</span></strong><br>
                <strong>Branch Address: -</strong> <span
                    data-ag-field="company_address">{{ $comp['address'] ?? '' }}</span>, <strong>Mob. No.</strong> <span
                    data-ag-field="company_phone_text">{{ $comp['phone_text'] ?? '' }}</span>, <strong>Email
                    Id-</strong> <span data-ag-field="company_email">{{ $comp['email'] ?? '' }}</span>.
            </p>

            <p class="ag-para-left">
                <strong>Represented by its Directors: -</strong>
                <span data-ag-field="signatories_block">
                    @if (!empty($sigs))
                        @foreach ($sigs as $idx => $sig)
                            @if ($idx > 0)
                                <br>
                            @endif
                            <strong>{{ $sig['full_name'] ?? '' }}</strong>,
                            <strong>{{ $sig['guardian_label'] ?? 'S/O' }}.-</strong>
                            {{ $sig['guardian_name'] ?? ($sig['father_name'] ?? '') }} aged about
                            <strong>{{ !empty($sig['age']) ? $sig['age'] : '___' }}</strong> years, occupation
                            <strong>Branch Address: -</strong> {{ $sig['branch_address'] ?? '' }}, <strong>Mob.
                                No.-</strong> {{ $sig['contact_no'] ?? '' }}, <strong>Email Id-</strong>
                            {{ $sig['email'] ?? '' }}.
                        @endforeach
                    @else
                        ________________________________________________
                    @endif
                </span>
            </p>

            <div class="vendors-gap"></div>

            <div class="party-label-center">(Hereinafter called the "VENDORS")</div>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">1 | Page</div>
        </div>
    </div>

    {{-- ==================== PAGE 2 OF 5 ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left"><span data-ag-field="agreement_no">{{ $agreeNo }}</span></div>
            <div class="a4-header-right">Page 2 of 5</div>
        </div>

        <div class="a4-content page-2-content">
            <div class="in-favour-title">IN FAVOUR OF</div>

            <p class="vendee-details-left">
                Name- <span data-ag-field="customer_name">{{ $cust['name'] ?? '' }}</span>, <span
                    data-ag-field="customer_guardian_label">{{ $cust['guardian_label'] ?? 'S/O' }}</span> <span
                    data-ag-field="customer_guardian_name">{{ $cust['guardian_name'] ?? '' }}</span>, Address - <span
                    data-ag-field="customer_communication_address">{{ $cust['communication_address'] ?? '' }}</span>.
            </p>

            <div class="vendee-party-left mb-3">[Herein after called the "VENDEE (PURCHASER)"]</div>

            <p class="ag-para ag-indent">
                Whereas the Vendor is the absolute owner of the peripheral land in <strong>Khata No.- <span
                        data-ag-field="khata_no">{{ $prop['khata_no'] ?? '' }}</span></strong>, <strong>Khesra No. -
                    <span data-ag-field="khesra_no">{{ $prop['khesra_no'] ?? '' }}</span></strong>, which has been
                divided into house site plots. The necessary permissions from the concerned authorities for this process
                are yet to be obtained. The plot numbers and locations may undergo minor changes. The residential
                project is named <strong>'<span data-ag-field="project_name">{{ $prop['project_name'] ?? '' }}</span>'
                    <span data-ag-field="phase_name">{{ $prop['phase_name'] ?? '' }}</span></strong>
            </p>

            <p class="ag-para ag-indent ag-full-bold">
                Whereas the Vendor has agreed and offered to plot situated on Plot No.- <span
                    data-ag-field="plot_numbers">{{ $prop['plot_numbers'] ?? '' }}</span> in Khata No.- <span
                    data-ag-field="khata_no">{{ $prop['khata_no'] ?? '' }}</span>, Khesra No. - <span
                    data-ag-field="khesra_no">{{ $prop['khesra_no'] ?? '' }}</span>, within the '<span
                    data-ag-field="project_name">{{ $prop['project_name'] ?? '' }}</span>' <span
                    data-ag-field="phase_name">{{ $prop['phase_name'] ?? '' }}</span> project, admeasuring a Total Plot
                Area of <span data-ag-field="page2_area">{{ $prop['page2_area'] ?? '' }}</span> sq. ft., located <span
                    data-ag-field="phase_location">{{ $prop['phase_location'] ?? '' }}</span> (hereinafter referred to
                as the 'said property'), to the Purchaser with the specifications and terms mutually agreed herein."
            </p>

            <p class="ag-para ag-indent">
                Whereas the Vendor has offered to sell, and the Purchaser has agreed to purchase, the said <strong>Plot
                    No.- <span data-ag-field="plot_numbers">{{ $prop['plot_numbers'] ?? '' }}</span></strong>,
                <strong>Pass Book No.- <span
                        data-ag-field="passbook_no">{{ $prop['passbook_no'] ?? '' }}</span></strong> for a
                <strong>Total consideration of ₹<span
                        data-ag-field="net_payable">{{ $prop['net_payable'] ?? '0' }}</span>/- (<span
                        data-ag-field="net_payable_words">{{ $prop['net_payable_words'] ?? '' }}</span>)</strong>, free
                from all encumbrances and strictly subject to the following Terms &amp; Conditions, and whereas the
                Purchaser has made the payment through cash, cash adjustment (including applicable discounts such as
                cash back policy and commission adjustment), and bank transfer (NEFT), and after applying all types of
                discounts and adjustments, this amount represents the final plot cost duly settled by the Purchaser in
                accordance with the agreed terms.
            </p>

            <p class="ag-para ag-indent">
                Whereas the Purchaser has on this day paid a sum of <strong>₹<span
                        data-ag-field="total_paid">{{ $pay['total_paid'] ?? '0' }}</span>/- (<span
                        data-ag-field="total_paid_words">{{ $pay['total_paid_words'] ?? '' }}</span>)</strong> as part
                payment towards the said property vide <strong>Pass Book No. - <span
                        data-ag-field="passbook_no">{{ $prop['passbook_no'] ?? '' }}</span></strong>,
                <span data-ag-field="payments_breakdown_clause">
                    @if (!empty($pay['has_payments']))
                        and such payment has been successfully made through multiple methods,
                        <strong>{{ $pay['breakdown_text'] }}.</strong> Bank transfer (UPI/NEFT);
                    @endif
                </span>
                and whereas all applicable discounts and adjustments have been duly applied and this amount represents
                the final plot cost attributable to payments received to date; now, therefore, <strong>the remaining
                    balance shall be paid within <span
                        data-ag-field="remaining_months">{{ $pay['remaining_months'] ?? 0 }}</span> months on the Date
                    of Booking (<span data-ag-field="booking_date">{{ $prop['booking_date'] ?? '' }}</span>) as per the
                    payment record mentioned in Pass Book No.- <span
                        data-ag-field="passbook_no">{{ $prop['passbook_no'] ?? '' }}</span>".</strong> The Vendor
                hereby agrees to issue a valid receipt for every payment received towards the said plot, and the
                Purchaser shall make all payments strictly in accordance with the payment schedule provided by the
                Vendor. Any delay or default in payment shall attract applicable penalties, interest, or other charges
                as determined by the Company.
            </p>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">2 | Page</div>
        </div>
    </div>

    {{-- ==================== PAGE 3 OF 5 (STATIC VILLA SCHEDULES & SPECS) ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left"><span data-ag-field="agreement_no">{{ $agreeNo }}</span></div>
            <div class="a4-header-right">Page 3 of 5</div>
        </div>

        <div class="a4-content page-3-content">
            <div class="section-heading">Payment Schedule for Simplex Villa (Only for Villa Customer)</div>
            <ol class="compact-list">
                <li>Booking Amount: ₹16,100/-</li>
                <li>Allotment of U/C @ 10% within 7 Days</li>
                <li>B.B.A. Amount @ 20% of U/C within 30 Days</li>
                <li>20% of U/C at First Layer Structure (D.P.C.)</li>
                <li>10% of U/C at Unit Registry</li>
                <li>20% Ground Floor Roof Level</li>
                <li>15% of U/C at Full Finishing</li>
                <li>Remaining Amt. of U/C at before 30 Days Handover</li>
            </ol>

            <div class="section-heading">Payment Schedule for Duplex Villa (Only for Villa Customer)</div>
            <ol class="compact-list">
                <li>Booking Amount: ₹16,100/-</li>
                <li>Allotment of Under Construction (U/C) @ 10% within 7 Days</li>
                <li>B.B.A. Amount @ 15% of U/C within 30 Days</li>
                <li>15% of U/C at First Layer Structure (D.P.C.)</li>
                <li>15% of U/C at Unit Registry</li>
                <li>15% at Ground Floor Roof Level</li>
                <li>15% at First Floor Roof Level</li>
                <li>10% of U/C at Full Finishing</li>
                <li>Remaining Amount to be paid before 30 Days of Handover</li>
            </ol>

            <div class="section-heading">CONSTRUCTION MATERIAL DETAILS (Only for Villa Customer)</div>

            <div class="sub-heading">Structural Materials</div>
            <div class="spec-line">Cement - Ultratech (or Equivalent)</div>
            <div class="spec-line">Iron/Steel - Balmukund (or Equivalent)</div>

            <div class="sub-heading">Plumbing &amp; Sanitary</div>
            <div class="spec-line">Pipes &amp; Fittings - Ashirvad (or Equivalent)</div>
            <div class="spec-line">Water Tanks - Ashirvad</div>
            <div class="spec-line">Bathroom Fittings - Hind ware (or Equivalent)</div>

            <div class="sub-heading">Electrical Works</div>
            <div class="spec-line">Wires &amp; Cables - Anchor (or Equivalent)</div>
            <div class="spec-line">Switches, Boards &amp; MCBs - Anchor (or Equivalent)</div>
            <div class="spec-line">Lights &amp; Fixtures - Anchor (or Equivalent)</div>

            <div class="sub-heading">Painting &amp; Finishing</div>
            <div class="spec-line">Interior &amp; Exterior Paint - Berger (or Equivalent)</div>
            <div class="spec-line">Primer - Berger (or Equivalent)</div>

            <div class="sub-heading">Fittings &amp; Fixtures</div>
            <div class="spec-line">Doors &amp; Windows - Aluminum + Grill + Wood Combination</div>

            <div class="sub-heading">Flooring &amp; Tiling</div>
            <div class="spec-line">Tiles / Granite - Branded Quality</div>

            <div class="section-heading mt-2">VILLA FEATURES Semi-Furnished (Only for Villa Customer)</div>
            <ol class="compact-list">
                <li>Modular Kitchen Setup (Basic)</li>
                <li>Wardrobe Space Provision</li>
                <li>False Ceiling with LED Lights</li>
                <li>Exterior Painting with Weather Shield</li>
                <li>Front Boundary Wall and Gate</li>
                <li>1 Car Parking Space</li>
                <li>Under Ground Septic Tank &amp; Soak Pit for regular waste water.</li>
                <li>The cost of a Submersible Water Pump or Hand Pump with Motor is not included in the Sale Price and
                    shall be borne by the Vendee/Purchaser.</li>
            </ol>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">3 | Page</div>
        </div>
    </div>

    {{-- ==================== PAGE 4 OF 5 (STATIC CLAUSES 1 TO 12) ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left"><span data-ag-field="agreement_no">{{ $agreeNo }}</span></div>
            <div class="a4-header-right">Page 4 of 5</div>
        </div>

        <div class="a4-content page-4-content">
            <p class="ag-para ag-indent ag-full-bold">
                <strong>The receipt of the said amount is hereby duly acknowledged, and the said amount shall constitute
                    a charge on the property agreed to be sold under this Agreement until the sale deed is duly executed
                    and registered or this Agreement is lawfully terminated."</strong>
            </p>

            <ol class="clauses-list">
                <li>The Purchaser shall bear all expenses relating to the sale, including stamp duty, registration
                    charges, drafting charges, and all other incidental expenses. Any expense, if any, for removal of
                    additional encumbrance/liability shall be borne by the Vendor.</li>
                <li>The Vendor hereby represents and warrants that the said property is free from all kinds of
                    encumbrances, liabilities, mortgages, or loans. In case any defect in the title deed is noticed at
                    any future date, the entire responsibility to rectify the same shall rest with the Vendor.</li>
                <li>If, even after full payment of the total sale consideration by the Purchaser, the Vendor fails to
                    execute and register the sale deed, the Company shall, in accordance with its rules and regulations,
                    refund the amount deposited by the Purchaser and, where necessary, pay reasonable
                    compensation/damages. Further, with the prior written consent of the Purchaser, the said plot/villa
                    may be transferred to any other phase or project of the Company.</li>
                <li>All development works shall be carried out as per the Company's prescribed schedule, which may
                    include a grand entrance gate, Vastu-compliant layout, round-the-clock (24&times;7) security,
                    blacktop/concrete roads, electricity supply, and street lighting, etc.</li>
                <li>All cash/bank payments shall be made only into the Company's designated bank account. Otherwise, the
                    Company shall not be liable in any manner. Payment made by cheque shall be considered valid only
                    after clearance/realization.</li>
                <li>If the Purchaser has purchased the plot/villa under an EMI plan, timely payment of EMIs as per the
                    prescribed schedule shall be mandatory. In case of default for three (3) consecutive months or
                    failure to complete full EMI payment within one year, the Company shall have full right, as per its
                    rules and regulations, to revise the applicable rate or transfer the plot/villa to any other phase
                    or project of the Company.</li>
                <li>The sale deed shall be executed by the Vendor in favor of the Purchaser or his/her nominee, and the
                    said sale deed shall include title, ownership, indemnity, and all other necessary terms, conditions,
                    covenants, representations, and statutory provisions.</li>
                <li>If the Purchaser, for any reason whatsoever, cancels the booking of the plot/villa, fails to make
                    the prescribed payments, or undertakes any activity, alteration, construction, transfer, or any
                    other act relating to the plot/villa without the prior written consent of the Company before the
                    stipulated period, the Company shall have full right to deduct to company norms of the total amount
                    deposited towards administrative charges, marketing expenses, and other incidental costs.</li>
                <li>The balance amount shall be refunded to the Purchaser's bank account within 90 (Ninety) days from
                    the date of receipt of the cancellation application, in accordance with the Company's prescribed
                    procedure.</li>
                <li>However, if cancellation of booking or failure to execute and register the sale deed occurs due to
                    the fault, omission, or negligence of the Vendor/Company, the Company shall refund the entire
                    principal amount deposited by the Purchaser without any deduction, along with bank interest or
                    approximately 5% (Five Percent) per annum simple interest, within 90 (Ninety) days.</li>
                <li>If the Purchaser violates any terms or conditions of this Agreement, the Company shall have the
                    right to cancel the booking of the plot/villa without any prior notice.</li>
                <li>Without the prior written consent of the Company, the Purchaser shall not transfer, assign,
                    mortgage, or create any third-party interest in respect of this Agreement or the property. Any
                    future taxes, charges, or government dues shall be borne by the Purchaser unless otherwise agreed in
                    writing.</li>
            </ol>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">4 | Page</div>
        </div>
    </div>

    {{-- ==================== PAGE 5 OF 5 (CLAUSES 13-14, SCHEDULE, BOUNDARIES, SIGNATORIES) ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left"><span data-ag-field="agreement_no">{{ $agreeNo }}</span></div>
            <div class="a4-header-right">Page 5 of 5</div>
        </div>

        <div class="a4-content page-5-content">
            <ol class="clauses-list" start="13">
                <li>Any modification or amendment to this Agreement shall be valid only if made in writing and duly
                    agreed upon by both parties. This Agreement shall be binding upon the parties hereto and their
                    respective legal heirs, successors, and nominees.</li>
                <li>The Company shall not be liable for any delay caused due to natural calamities, government orders,
                    court restraints, pandemics, or other force majeure events, and the time for performance shall stand
                    automatically extended. Any dispute arising out of this Agreement shall be referred to a Sole
                    Arbitrator at Darbhanga, and the courts at Darbhanga shall have exclusive jurisdiction. All terms
                    and information relating to this Agreement shall remain confidential and shall not be disclosed to
                    any third party without prior written consent, except as required by law.</li>
            </ol>

            <div class="schedule-title">SCHEDULE OF PROPERTY AGREED TO BE SOLD</div>

            <p class="ag-para ag-full-bold">
                Plot No.- <span data-ag-field="plot_numbers">{{ $prop['plot_numbers'] ?? '' }}</span>, Admeasuring
                <span data-ag-field="page5_area">{{ $prop['page5_area'] ?? '' }}</span> Sq. Ft in Khata No.- <span
                    data-ag-field="khata_no">{{ $prop['khata_no'] ?? '' }}</span>, Khesra No. - <span
                    data-ag-field="khesra_no">{{ $prop['khesra_no'] ?? '' }}</span> located at <span
                    data-ag-field="phase_location">{{ $prop['phase_location'] ?? '' }}</span>.
            </p>

            <table class="boundary-table">
                <tr>
                    <td class="b-pair">NORTH: - <span
                            data-ag-field="boundary_north">{{ $bounds['north'] ?? 'N/A' }}</span></td>
                    <td class="b-pair">SOUTH: - <span
                            data-ag-field="boundary_south">{{ $bounds['south'] ?? 'N/A' }}</span></td>
                </tr>
                <tr>
                    <td class="b-pair">EAST: - <span
                            data-ag-field="boundary_east">{{ $bounds['east'] ?? 'N/A' }}</span></td>
                    <td class="b-pair">WEST: - <span
                            data-ag-field="boundary_west">{{ $bounds['west'] ?? 'N/A' }}</span></td>
                </tr>
            </table>

            <p class="ag-para ag-indent mt-3">
                In witness where of the parties hereto set their hands to this deed of agreement of the date first above
                mentioned in the presence of the following witnesses:
            </p>

            <div class="sig-row-three">
                <div class="sig-cell">MARKETING MEMBER</div>
                <div class="sig-cell">TEAM HEAD</div>
            </div>

            <div class="witness-row-two">
                <div class="witness-cell">WITNESS: -</div>
                <div class="witness-cell">WITNESS: -</div>
            </div>

            <div class="party-row-two">
                <div class="party-cell">VENDEE</div>
                <div class="party-cell">VENDORS</div>
            </div>

            <div class="customer-note-box">
                <p class="note-text">
                    <strong>NOTE: - I <span data-ag-field="customer_name">{{ $cust['name'] ?? '' }}</span> have
                        Carefully read, understood and agree to this Agreement Before signing it.</strong>
                </p>
                <div class="customer-sig-line" style="text-align:center;">(Customer Signature &amp; Date)</div>
            </div>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">5 | Page</div>
        </div>
    </div>

</div>
