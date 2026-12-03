// Payroll formulas (from the Lesson 14 Activity 5 payroll form).
// All amounts are per cut-off (two cut-offs a month, 24 a year).

const $ = (id) => document.getElementById(id);
const round2 = (x) => Math.round((x + Number.EPSILON) * 100) / 100;
const val = (id) => { const v = parseFloat($(id).value); return isNaN(v) ? 0 : v; };
const setVal = (id, v) => { $(id).value = round2(v).toFixed(2); };

// ===== Contribution tables =====

// SSS: [gross income from, contribution]. The last row whose "from" the gross reaches applies.
const SSS_TABLE = [
    [1000, 36.30],   [1250, 54.50],   [1750, 72.70],   [2250, 90.80],   [2750, 109.00],
    [3250, 127.20],  [3750, 145.30],  [4250, 163.50],  [4750, 181.70],  [5250, 199.80],
    [5750, 218.00],  [6250, 236.29],  [6750, 254.30],  [7250, 272.50],  [7750, 290.70],
    [8250, 308.80],  [8750, 327.00],  [9250, 345.20],  [9750, 363.30],  [10250, 381.50],
    [10750, 399.70], [11250, 417.88], [11750, 436.00], [12250, 454.20], [12750, 472.30],
    [13250, 490.50], [13750, 508.70], [14250, 526.80], [14750, 545.00], [15250, 563.20],
    [15750, 581.30]
];
function sssContribution(gross) {
    let amount = 0;   // below 1,000: no contribution
    SSS_TABLE.forEach(([from, contrib]) => { if (gross >= from) { amount = contrib; } });
    return amount;
}

// PhilHealth: 137.50 up to 10,000; then 13.75 more for every 1,000 (or part of it) up to 39,000;
// 543.13 up to 39,999.99; 550.00 from 40,000.
function philhealthContribution(gross) {
    if (gross <= 10000) { return 137.50; }
    if (gross <= 39000) { return Math.ceil(gross / 1000) * 13.75; }
    if (gross < 40000)  { return 543.13; }
    return 550.00;
}

// Pag-IBIG: fixed 100.00.
function pagibigContribution() {
    return 100.00;
}

// Income tax (2016 tax table): gross x 24 gives the yearly income, the bracket is applied,
// and the yearly tax is divided back by 24.
const TAX_BRACKETS = [
    // [yearly income up to, base tax, rate on the excess over "from", from]
    [250000,   0,       0,    0],
    [400000,   0,       0.20, 250000],
    [800000,   30000,   0.25, 400000],
    [2000000,  130000,  0.30, 800000],
    [8000000,  490000,  0.32, 2000000],
    [Infinity, 2410000, 0.35, 8000000]
];
function incomeTax(gross) {
    const yearly = gross * 24;
    const [, base, rate, from] = TAX_BRACKETS.find(([upTo]) => yearly <= upTo);
    return (base + (yearly - from) * rate) / 24;
}

// ===== Calculations =====

// Income / Cut Off = Rate / Hour x No. of Hours / Cut Off (for the three income sections).
function calcIncomes() {
    ['basic', 'hon', 'other'].forEach((p) => setVal(p + '_income', val(p + '_rate') * val(p + '_hours')));
}

// Gross Income = Basic + Honorarium + Other income; the regular deductions follow from it.
function calcGross() {
    calcIncomes();
    const gross = round2(val('basic_income') + val('hon_income') + val('other_income'));
    setVal('gross_income', gross);
    setVal('sss', sssContribution(gross));
    setVal('philhealth', philhealthContribution(gross));
    setVal('pagibig', pagibigContribution());
    setVal('income_tax', incomeTax(gross));
}

// Total Deductions = contributions + loans and savings; Net Income = Gross - Total Deductions.
function calcNet() {
    calcGross();
    const contributions = ['sss', 'philhealth', 'pagibig', 'income_tax'].reduce((sum, id) => sum + val(id), 0);
    const loans = ['sss_loan', 'pagibig_loan', 'savings_deposit', 'savings_loan', 'salary_loan', 'other_loans']
        .reduce((sum, id) => sum + val(id), 0);
    setVal('total_deductions', contributions + loans);
    setVal('net_income', val('gross_income') - val('total_deductions'));
}

// ===== Wire up the page =====
['basic', 'hon', 'other'].forEach((p) => {
    $(p + '_rate').addEventListener('input', calcIncomes);
    $(p + '_hours').addEventListener('input', calcIncomes);
});
$('btn-gross').addEventListener('click', calcGross);
$('btn-net').addEventListener('click', calcNet);

// Recalculate everything right before Save or Update is submitted (Search is left alone).
$('payroll-form').addEventListener('submit', (e) => {
    const action = e.submitter ? e.submitter.value : '';
    if (action === 'save' || action === 'update') { calcNet(); }
});
