// ===== Constants: every rate/limit from the professor's formula goes here =====
// Set FORMULA_READY to true after you fill in the constants and calcRegularDeductions() below.
const FORMULA_READY = false;

const SSS_RATE        = 0;   // TODO: from docs/payroll-formula
const PHILHEALTH_RATE = 0;   // TODO
const PAGIBIG_RATE    = 0;   // TODO
const TAX_RATE        = 0;   // TODO
// Add more constants here (caps, brackets, minimums) if the formula needs them.
// ==============================================================================

const $ = (id) => document.getElementById(id);
const round2 = (x) => Math.round((x + Number.EPSILON) * 100) / 100;
const val = (id) => { const v = parseFloat($(id).value); return isNaN(v) ? 0 : v; };
const setVal = (id, v) => { $(id).value = round2(v).toFixed(2); };

// Income / Cut Off = Rate / Hour x No. of Hours / Cut Off (for the three income sections).
function calcIncomes() {
    ['basic', 'hon', 'other'].forEach((p) => setVal(p + '_income', val(p + '_rate') * val(p + '_hours')));
}

// Gross Income = Basic + Honorarium + Other income.
function calcGross() {
    calcIncomes();
    setVal('gross_income', val('basic_income') + val('hon_income') + val('other_income'));
}

// >>> PASTE THE PROFESSOR'S FORMULA HERE <<<
// Inputs: gross, basic income, dependents status (text). Returns the four regular deductions.
function calcRegularDeductions(gross, basic, dependents) {
    return {
        sss:        gross * SSS_RATE,
        philhealth: gross * PHILHEALTH_RATE,
        pagibig:    gross * PAGIBIG_RATE,
        income_tax: gross * TAX_RATE
    };
}

// Net Income = Gross Income - Total Deductions (regular + other loans).
function calcNet() {
    calcGross();
    const d = calcRegularDeductions(val('gross_income'), val('basic_income'), $('qualified_dependents').value);
    ['sss', 'philhealth', 'pagibig', 'income_tax'].forEach((k) => setVal(k, d[k]));

    const loans = ['sss_loan', 'pagibig_loan', 'savings_deposit', 'savings_loan', 'salary_loan', 'other_loans']
        .reduce((sum, id) => sum + val(id), 0);
    setVal('total_deductions', val('sss') + val('philhealth') + val('pagibig') + val('income_tax') + loans);
    setVal('net_income', val('gross_income') - val('total_deductions'));
}

// Wire up the page.
if (!FORMULA_READY) { $('formula-warning').hidden = false; }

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
