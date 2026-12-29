{{-- Exact 4-Page A4 Allotment Letter Document (Shared by View, Finalize Template & Browsershot Print) --}}
@php
    $refNo = $doc['ref_no'] ?? '';
    $allotDate = $doc['allotment_date'] ?? '';
    $wmLogo = $doc['watermark_logo'] ?? null;
    $headerHtml = $doc['header_html'] ?? '';
    $comp = $doc['company'] ?? [];
    $sigs = $doc['signatories'] ?? [];
    $cust = $doc['customer'] ?? [];
    $prop = $doc['property'] ?? [];
    $pay = $doc['payments'] ?? [];

    $chargeDisplay = !empty($prop['charge_name']) ? '(' . $prop['charge_name'] . '), ' : '';
    $typeCatDisplay = !empty($prop['type_category_display']) ? $prop['type_category_display'] . ', ' : '';
@endphp

<div class="allotment-doc-bundle">

    {{-- ==================== PAGE 1 OF 4 ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        {{-- Letterhead Top Blank Gap (150px) --}}
        <div class="al-letterhead-gap"></div>

        <div class="a4-content al-page-1-content">
            <div class="al-ref-date-row">
                <div><strong>Ref No.- <span data-al-field="ref_no">{{ $refNo }}</span></strong></div>
                <div><strong>Date- <span data-al-field="allotment_date">{{ $allotDate }}</span></strong></div>
            </div>

            <div class="al-main-title">ALLOTMENT LETTER FOR PLOT &amp; VILLA</div>

            <p class="al-para-center">
                This deed of Allotment Letter is made and executed on this the <strong><span
                        data-al-field="allotment_date">{{ $allotDate }}</span></strong> day of by and between:
            </p>

            <p class="al-para-left al-first-indent">
                <strong>M/s. <span data-al-field="company_name">{{ $comp['name'] ?? '' }}</span></strong>, <strong>CIN:
                    <span data-al-field="company_cin_no">{{ $comp['cin_no'] ?? '' }}</span></strong><br>
                <strong>Branch Address: -</strong> <span
                    data-al-field="company_address">{{ $comp['address'] ?? '' }}</span>, <strong>Mob. No.</strong> <span
                    data-al-field="company_phone_text">{{ $comp['phone_text'] ?? '' }}</span>, <strong>Email
                    Id-</strong> <span data-al-field="company_email">{{ $comp['email'] ?? '' }}</span>.
            </p>

            <p class="al-para-left">
                <strong>Represented by its Directors: -</strong>
                <span data-al-field="signatories_block">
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

            <div class="al-party-center">(Hereinafter called the "VENDORS")</div>

            <div class="al-in-favour-title">IN FAVOUR OF</div>

            <p class="al-vendee-left">
                Name- <span data-al-field="customer_name">{{ $cust['name'] ?? '' }}</span>, <span
                    data-al-field="customer_guardian_label">{{ $cust['guardian_label'] ?? 'S/O' }}</span>- <span
                    data-al-field="customer_guardian_name">{{ $cust['guardian_name'] ?? '' }}</span>, Address - <span
                    data-al-field="customer_communication_address">{{ $cust['communication_address'] ?? '' }}</span>,
                Mob No.- <span data-al-field="customer_mobile">{{ $cust['mobile'] ?? '' }}</span>.
            </p>

            <div class="al-vendee-party-left">[Herein after called the "VENDEE (PURCHASER)"]</div>

            <p class="al-para al-indent al-full-bold">
                Whereas the Vendor has agreed and offered to plot situated on <span
                    data-al-field="unit_descriptor">{{ $prop['unit_descriptor'] ?? 'Plot/Villa' }}</span> Unit No. -
                <span data-al-field="plot_numbers">{{ $prop['plot_numbers'] ?? '' }}</span>, in Khata No. - <span
                    data-al-field="khata_no">{{ $prop['khata_no'] ?? '' }}</span>, Khesra No. - <span
                    data-al-field="khesra_no">{{ $prop['khesra_no'] ?? '' }}</span>, within the '<span
                    data-al-field="project_name">{{ $prop['project_name'] ?? '' }}</span> <span
                    data-al-field="phase_name">{{ $prop['phase_name'] ?? '' }}</span>' project, Plot Dimensions – <span
                    data-al-field="plot_dimensions">{{ $prop['plot_dimensions'] ?? '' }}</span>, admeasuring a Total
                Plot Area of <span data-al-field="total_area">{{ $prop['total_area'] ?? '' }}</span> sq. ft. <span
                    data-al-field="charge_badge">{{ $chargeDisplay }}</span><span
                    data-al-field="type_category_badge">{{ $typeCatDisplay }}</span>Road Width- <span
                    data-al-field="road_width">{{ $prop['road_width'] ?? '20 Feet' }}</span>, located at <span
                    data-al-field="phase_location">{{ $prop['phase_location'] ?? '' }}</span> (hereinafter referred to
                as the 'said property'), to the Purchaser with the specifications and terms mutually agreed herein."
            </p>

            <p class="al-para al-indent">
                Whereas the Vendor has offered to sell and the Purchaser/Allottee has agreed to purchase the said
                <strong><span data-al-field="unit_descriptor">{{ $prop['unit_descriptor'] ?? 'Plot/Villa' }}</span>
                    Unit No. - <span data-al-field="plot_numbers">{{ $prop['plot_numbers'] ?? '' }}</span></strong>,
                free from all encumbrances, for a total sale consideration of <strong>₹<span
                        data-al-field="net_payable">{{ $prop['net_payable'] ?? '0' }}</span>/- (<span
                        data-al-field="net_payable_words">{{ $prop['net_payable_words'] ?? '' }}</span>)</strong>, as
                mutually agreed and finalized after applying all applicable discounts and adjustments, if any, and
                subject to the terms and conditions of this allotment.
            </p>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">Page 1 of 4</div>
        </div>
    </div>

    {{-- ==================== PAGE 2 OF 4 ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left">Ref No.- <span data-al-field="ref_no">{{ $refNo }}</span></div>
            <div class="a4-header-right">Date- <span data-al-field="allotment_date">{{ $allotDate }}</span></div>
        </div>

        <div class="a4-content al-page-2-content">
            <p class="al-para al-indent">
                Against the aforesaid sale consideration, the Purchaser/Allottee has paid <strong>₹<span
                        data-al-field="paid_amount">{{ $pay['paid_amount'] ?? '0' }}</span>/- (<span
                        data-al-field="paid_amount_words">{{ $pay['paid_amount_words'] ?? '' }}</span>)</strong>, being
                <strong><span data-al-field="paid_percent">{{ $pay['paid_percent'] ?? '10' }}</span>%</strong> of the
                total sale consideration, towards the Allotment Amount against <strong>Pass Book No. <span
                        data-al-field="passbook_no">{{ $prop['passbook_no'] ?? '' }}</span></strong>, through Cash
                and/or Bank Transfer (NEFT/UPI), receipt of which is hereby duly acknowledged by the Company. As
                mutually agreed, the Purchaser/Allottee shall pay a further sum of <strong>₹<span
                        data-al-field="further_amount">{{ $pay['further_amount'] ?? '0' }}</span>/- (<span
                        data-al-field="further_amount_words">{{ $pay['further_amount_words'] ?? '' }}</span>)</strong>,
                being <strong><span
                        data-al-field="further_percent">{{ $pay['further_percent'] ?? '15' }}</span>%</strong> of the
                total sale consideration, within Three Months from the Date of Booking (<span
                    data-al-field="booking_date">{{ $prop['booking_date'] ?? '' }}</span>). Upon receipt of the said
                amount, the total payment received shall become <strong>₹<span
                        data-al-field="milestone_25_amount">{{ $pay['milestone_25_amount'] ?? '0' }}</span>/- (<span
                        data-al-field="milestone_25_words">{{ $pay['milestone_25_words'] ?? '' }}</span>)</strong>,
                equivalent to <strong>25%</strong> of the total sale consideration. The remaining balance of
                <strong>₹<span data-al-field="remaining_balance">{{ $pay['remaining_balance'] ?? '0' }}</span>/- (<span
                        data-al-field="remaining_words">{{ $pay['remaining_words'] ?? '' }}</span>)</strong> shall
                thereafter be paid in accordance with the applicable Payment Schedule/EMI Plan recorded in <strong>Pass
                    Book No.- <span data-al-field="passbook_no">{{ $prop['passbook_no'] ?? '' }}</span></strong> within
                the stipulated timelines and subject to all applicable terms, conditions, rules and regulations
                governing the allotment and sale of the said Villa/Plot.
            </p>

            <p class="al-para al-indent">
                The Vendor hereby agrees to issue a valid receipt for every payment received towards the said plot, and
                the Purchaser shall make all payments strictly in accordance with the payment schedule provided by the
                Vendor. Any delay or default in payment shall attract applicable penalties, interest, or other charges
                as determined by the Company.
            </p>

            <div class="al-section-heading">Payment Schedule for Duplex Villa</div>
            <ol class="al-compact-list">
                <li>Booking Amount: ₹16,100/-</li>
                <li>Allotment of Under Construction (U/C) @ 10% within 7 Days</li>
                <li>B.B.A. Amount @ 15% of U/C within 30 Days</li>
                <li>15% of U/C at Unit Registry</li>
                <li>15% of U/C at First Layer Structure (D.P.C.)</li>
                <li>15% at Ground Floor Roof Level</li>
                <li>15% at First Floor Roof Level</li>
                <li>10% of U/C at Full Finishing</li>
                <li>Remaining Amount to be paid before 30 Days of Handover</li>
            </ol>

            <div class="al-section-heading">CONSTRUCTION MATERIAL DETAILS</div>

            <div class="al-sub-heading">Structural Materials</div>
            <div class="al-spec-line">Cement - Ultratech (or Equivalent)</div>
            <div class="al-spec-line">Iron/Steel - Balmukund (or Equivalent)</div>

            <div class="al-sub-heading">Plumbing &amp; Sanitary</div>
            <div class="al-spec-line">Pipes &amp; Fittings - Ashirvad (or Equivalent)</div>
            <div class="al-spec-line">Water Tanks - Ashirvad</div>
            <div class="al-spec-line">Bathroom Fittings - Hind ware (or Equivalent)</div>

            <div class="al-sub-heading">Electrical Works</div>
            <div class="al-spec-line">Wires &amp; Cables - Anchor (or Equivalent)</div>
            <div class="al-spec-line">Switches, Boards &amp; MCBs - Anchor (or Equivalent)</div>
            <div class="al-spec-line">Lights &amp; Fixtures - Anchor (or Equivalent)</div>

            <div class="al-sub-heading">Painting &amp; Finishing</div>
            <div class="al-spec-line">Interior &amp; Exterior Paint - Berger (or Equivalent)</div>
            <div class="al-spec-line">Primer - Berger (or Equivalent)</div>

            <div class="al-sub-heading">Fittings &amp; Fixtures</div>
            <div class="al-spec-line">Doors &amp; Windows - Wood Combination + Aluminum + Grill</div>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">Page 2 of 4</div>
        </div>
    </div>

    {{-- ==================== PAGE 3 OF 4 ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left">Ref No.- <span data-al-field="ref_no">{{ $refNo }}</span></div>
            <div class="a4-header-right">Date- <span data-al-field="allotment_date">{{ $allotDate }}</span></div>
        </div>

        <div class="a4-content al-page-3-content">
            <div class="al-sub-heading" style="margin-top: 0;">Flooring &amp; Tiling</div>
            <div class="al-spec-line mb-2">Tiles / Granite - Branded Quality</div>

            <div class="al-section-heading">VILLA FEATURES Semi-Furnished</div>
            <ol class="al-compact-list">
                <li>Raw Kitchen Setup</li>
                <li>Wardrobe Space Provision</li>
                <li>Ceiling with LED Lights</li>
                <li>Exterior Painting with Weather Shield</li>
                <li>Front Boundary Wall and Gate</li>
                <li>1 Car Parking Space</li>
                <li>Under Ground Septic Tank &amp; Soak Pit for regular waste water.</li>
                <li>The cost of a Submersible Water Pump or Hand Pump with Motor is not included in the Sale Price and
                    shall be borne by the Vendee/Purchaser.</li>
            </ol>

            <div class="al-section-heading">PROMOTER'S ASSURANCES</div>
            <ol class="al-clauses-list">
                <li>The Project shall be developed in accordance with applicable laws, sanctioned/approved plans and
                    permissions applicable to the Project.</li>
                <li>The Promoter shall make reasonable efforts to complete the development and hand over possession
                    within the stipulated/committed period, subject to the terms of the Agreement for Sale and
                    applicable law.</li>
                <li>The Plot/Unit allotted under this Allotment Letter shall be subject to the approved layout,
                    demarcation, measurements and applicable statutory requirements.</li>
                <li>The Promoter shall execute the applicable Agreement for Sale/Builder-Buyer Agreement with the
                    Allottee in accordance with applicable law.</li>
                <li>The specifications, development works, amenities and other facilities shall be governed by the
                    Agreement for Sale, approved project documents and applicable plans.</li>
                <li>The Plot/Unit and the rights relating thereto shall be provided to the Allottee strictly in
                    accordance with the final registered Agreement for Sale/Conveyance/Sale Deed and applicable law.
                </li>
            </ol>

            <div class="al-section-heading">ALLOTTEE'S OBLIGATIONS</div>
            <ol class="al-clauses-list" start="7">
                <li>The Allottee shall make all payments within the stipulated dates and in accordance with the agreed
                    Payment Schedule.</li>
                <li>Any delay or default in payment shall be governed by the terms and conditions of the Agreement for
                    Sale and applicable law.</li>
                <li>The Allottee shall timely provide PAN, Aadhaar, photographs, address proof, bank/payment details and
                    all other documents required for allotment, agreement and registration.</li>
                <li>The Allottee shall comply with all applicable rules, regulations, policies and lawful terms
                    governing <strong><span data-al-field="project_name">{{ $prop['project_name'] ?? '' }}</span>
                        <span data-al-field="phase_name">{{ $prop['phase_name'] ?? '' }}</span></strong>. The Allottee
                    shall not undertake any unauthorized construction, alteration, encroachment or modification contrary
                    to the approved layout and/or applicable rules.</li>
            </ol>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">Page 3 of 4</div>
        </div>
    </div>

    {{-- ==================== PAGE 4 OF 4 ==================== --}}
    <div class="a4-sheet">
        @if ($wmLogo)
            <div class="a4-watermark">
                <img src="{{ $wmLogo }}" alt="Watermark">
            </div>
        @endif

        <div class="a4-header">
            <div class="a4-header-left">Ref No.- <span data-al-field="ref_no">{{ $refNo }}</span></div>
            <div class="a4-header-right">Date- <span data-al-field="allotment_date">{{ $allotDate }}</span></div>
        </div>

        <div class="a4-content al-page-4-content">
            <div class="al-section-heading" style="margin-top: 0;">POSSESSION &amp; REGISTRATION</div>
            <ol class="al-clauses-list" start="11">
                <li>Possession of the allotted Plot/Unit shall be offered in accordance with the terms of the Agreement
                    for Sale and upon fulfilment of the applicable statutory requirements.</li>
                <li>The Allottee shall clear all outstanding dues, charges, taxes and other applicable amounts before
                    registration of the final Conveyance/Sale Deed and/or handing over of possession.</li>
                <li>The final rights, title and interest in the Plot/Unit shall be governed by the duly executed and
                    registered documents.</li>
            </ol>

            <div class="al-section-heading">CANCELLATION/TERMINATION</div>
            <ol class="al-clauses-list" start="14">
                <li>If the Allottee voluntarily seeks cancellation or withdrawal, the refund and permissible deductions,
                    if any, shall be processed in accordance with the applicable Agreement for Sale, the Company's
                    applicable refund policy and prevailing law.</li>
                <li>Where cancellation or refund arises due to any default attributable to the Promoter/Company, the
                    refund shall be processed in accordance with the applicable refund policy and terms and conditions
                    of the Company, as in force and applicable to the said booking/allotment.</li>
            </ol>

            <div class="al-section-heading">JURISDICTION &amp; DISPUTE RESOLUTION</div>
            <ol class="al-clauses-list" start="16">
                <li>Any dispute arising out of or relating to this Allotment Letter, the booking/allotment, or the said
                    Plot/Unit shall be subject to the exclusive jurisdiction of the competent courts at Darbhanga,
                    Bihar, subject to applicable law.</li>
            </ol>

            <div class="al-section-heading">DECLARATION &amp; ACCEPTANCE</div>
            <ol class="al-clauses-list" start="17">
                <li>The Allottee confirms that he/she has carefully read and understood the contents, terms and
                    conditions of this Allotment Letter and agrees to comply with the same.</li>
                <li>The Allottee further confirms that all details, information and documents submitted by him/her are
                    true and correct.</li>
                <li>This Allotment Letter shall be read together with the Booking/Application Form, Payment Schedule,
                    Agreement for Sale/Builder-Buyer Agreement and other applicable Project documents.</li>
            </ol>

            <div class="al-sig-row-four">
                <div class="al-sig-cell">WITNESS</div>
                <div class="al-sig-cell">VENDEE</div>
                <div class="al-sig-cell">PROJECT DIRECTOR</div>
                <div class="al-sig-cell">VENDORS</div>
            </div>

            <div class="al-customer-note-box">
                <p class="al-note-text">
                    <strong>NOTE: - I <span data-al-field="customer_name">{{ $cust['name'] ?? '' }}</span>, <span
                            data-al-field="customer_guardian_label">{{ $cust['guardian_label'] ?? 'S/O' }}</span>-
                        <span data-al-field="customer_guardian_name">{{ $cust['guardian_name'] ?? '' }}</span>, have
                        Carefully read, understood and agree to this Allotment Letter Before signing it.</strong>
                </p>
                <div class="al-customer-sig-line" style="text-align: center;">(Customer Signature &amp; Date)</div>
            </div>
        </div>

        <div class="a4-footer">
            <div class="footer-sig-item">Project Director Signature</div>
            <div class="footer-sig-item">Customer Signature</div>
            <div class="footer-sig-item">Authorized Signatory</div>
            <div class="footer-page-no">Page 4 of 4</div>
        </div>
    </div>

</div>
