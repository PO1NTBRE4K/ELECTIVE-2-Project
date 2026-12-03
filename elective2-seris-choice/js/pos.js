// POS page logic: pick product, discount, change, keypad, Save/Update/New.
(function () {
    var RATES = { 'Senior Citizen': 0.30, 'With Disc. Card': 0.20, 'Employee Disc.': 0.15, 'No Discount': 0 };
    var $ = function (id) { return document.getElementById(id); };
    var f = {
        search: $('search'), select: $('category-select'), name: $('item-name'), qty: $('quantity'),
        price: $('price'), disc: $('discount-amount'), net: $('discounted-amount'),
        tqty: $('total-quantity'), tdisc: $('total-discount'), tnet: $('total-discounted'),
        cash: $('cash-given'), change: $('change'), msg: $('pos-msg')
    };
    var items = document.querySelectorAll('.pos-item');
    var groups = document.querySelectorAll('.pos-group');
    var radios = document.querySelectorAll('input[name="discount"]');
    var lastSaleId = null;   // sale_id of the sale just saved (used by Update)
    var active = f.cash;     // field the keypad types into

    function cents(n) { return Math.round(n * 100); }
    function option() {
        for (var i = 0; i < radios.length; i++) { if (radios[i].checked) { return radios[i].value; } }
        return '';
    }
    function say(text, ok) {
        f.msg.textContent = text;
        f.msg.className = 'pos-msg ' + (text ? (ok ? 'pos-msg-ok' : 'pos-msg-error') : '');
    }

    // Reads a field. Understands simple sums such as 5×3+2 (no eval used).
    function readNum(el) {
        var t = el.value.replace(/×/g, '*').replace(/÷/g, '/').replace(/−/g, '-').replace(/\s+/g, '');
        if (!/^(\d+\.?\d*|\.\d+)([+\-*\/](\d+\.?\d*|\.\d+))*$/.test(t)) { return NaN; }
        var tk = t.match(/\d+\.?\d*|\.\d+|[+\-*\/]/g);
        var out = [parseFloat(tk[0])];
        for (var i = 1; i < tk.length; i += 2) {
            var n = parseFloat(tk[i + 1]);
            if (tk[i] === '*') { out[out.length - 1] *= n; }
            else if (tk[i] === '/') { out[out.length - 1] /= n; }
            else { out.push(tk[i] === '-' ? -n : n); }
        }
        return out.reduce(function (a, b) { return a + b; }, 0);
    }

    // Discount math for the current product, quantity and option. Returns null if anything is missing.
    function calc() {
        var qty = readNum(f.qty), price = parseFloat(f.price.value), opt = option();
        if (!f.name.value || !(qty >= 1) || qty !== Math.floor(qty) || !opt) { return null; }
        var sub = Math.round(price * qty * 100) / 100;
        var disc = Math.round(sub * RATES[opt] * 100) / 100;
        return { qty: qty, disc: disc, net: Math.round((sub - disc) * 100) / 100 };
    }

    function show() {
        var c = calc();
        f.disc.value = f.tdisc.value = c ? c.disc.toFixed(2) : '';
        f.net.value = f.tnet.value = c ? c.net.toFixed(2) : '';
        f.tqty.value = c ? c.qty : '';
        f.change.value = '';
    }

    // Returns an error message, or '' when Calculate Change / Save / Update may go ahead.
    function validate() {
        if (!f.name.value) { return 'Choose a product first.'; }
        var qty = readNum(f.qty);
        if (!(qty >= 1) || qty !== Math.floor(qty)) { return 'Quantity must be a whole number, 1 or more.'; }
        if (!option()) { return 'Choose a discount option.'; }
        var cash = readNum(f.cash);
        if (isNaN(cash)) { return 'Enter the cash given.'; }
        if (cents(cash) < cents(calc().net)) { return 'Cash given is less than the discounted total.'; }
        return '';
    }

    function selectProduct(name, price) {
        f.name.value = name;
        f.price.value = price;
        items.forEach(function (it) { it.classList.toggle('selected', it.dataset.name === name); });
        say('', true);
        show();
    }

    // ---- Product pick: grid click, dropdown, search filter ----
    items.forEach(function (it) {
        it.addEventListener('click', function () { selectProduct(it.dataset.name, it.dataset.price); });
    });
    // While something is typed in Search, matches from every category are shown as you type;
    // with Search empty, the chosen category is shown.
    function filterProducts() {
        var cat = f.select.value, q = f.search.value.trim().toLowerCase(), shown = 0;
        var browsing = cat !== '' || q !== '';
        items.forEach(function (it) {
            var match = browsing &&
                        (q !== '' ? it.dataset.name.toLowerCase().indexOf(q) !== -1
                                  : it.dataset.cat === cat);
            it.hidden = !match;
            if (match) { shown++; }
        });
        groups.forEach(function (g) { g.hidden = !g.querySelector('.pos-item:not([hidden])'); });
        $('pos-hint').hidden = browsing;
        $('pos-empty').hidden = !(browsing && shown === 0);
    }
    f.select.addEventListener('change', function () { f.search.value = ''; filterProducts(); });
    f.search.addEventListener('input', filterProducts);
    $('btn-search').addEventListener('click', filterProducts);
    var DEFAULT_CATEGORY = 'utensils';   // shown when the page loads
    f.select.value = DEFAULT_CATEGORY;
    filterProducts();

    f.qty.addEventListener('input', show);
    radios.forEach(function (r) { r.addEventListener('change', show); });

    // ---- Buttons ----
    $('btn-calc').addEventListener('click', function () {
        var err = validate();
        if (err) { f.change.value = ''; say(err, false); return; }
        var cash = readNum(f.cash);
        f.cash.value = cash.toFixed(2);
        f.change.value = ((cents(cash) - cents(calc().net)) / 100).toFixed(2);
        say('', true);
    });

    function send(action) {
        if (action === 'update' && lastSaleId === null) { say('Save a sale first, then you can update it.', false); return; }
        var err = validate();
        if (err) { f.change.value = ''; say(err, false); return; }
        var body = new FormData();
        body.append('action', action);
        body.append('name', f.name.value);
        body.append('quantity', readNum(f.qty));
        body.append('option', option());
        body.append('cash', readNum(f.cash));
        if (action === 'update') { body.append('sale_id', lastSaleId); }
        fetch('pos.php', { method: 'POST', body: body })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.ok) {
                    lastSaleId = d.sale_id;
                    f.cash.value = readNum(f.cash).toFixed(2);
                    f.change.value = d.change;
                }
                say(d.message, d.ok);
            })
            .catch(function () { say('Could not reach the server. Log in again and retry.', false); });
    }
    $('btn-save').addEventListener('click', function () { send('save'); });
    $('btn-update').addEventListener('click', function () { send('update'); });

    $('btn-new').addEventListener('click', function () {
        [f.name, f.price, f.disc, f.net, f.tqty, f.tdisc, f.tnet, f.cash, f.change, f.search].forEach(function (el) { el.value = ''; });
        f.qty.value = '1';
        if (f.select.value === '') { f.select.value = DEFAULT_CATEGORY; }   // keep the category being viewed
        radios.forEach(function (r) { r.checked = false; });
        items.forEach(function (it) { it.classList.remove('selected'); });
        filterProducts();
        lastSaleId = null;
        say('', true);
    });

    // ---- Keypad: types into the last selected field (Search, Quantity or Cash Given) ----
    [f.search, f.qty, f.cash].forEach(function (el) {
        el.addEventListener('focus', function () { active = el; });
    });
    document.querySelectorAll('.pos-key').forEach(function (b) {
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });   // keep the field selected
        b.addEventListener('click', function () {
            var k = b.dataset.key;
            if (k !== 'ENTER') {
                active.value += k;
                active.dispatchEvent(new Event('input'));
                return;
            }
            if (active === f.search) { return; }
            var n = readNum(active);   // ENTER works out sums such as 2×3+1
            if (!isFinite(n)) { say('Check the numbers you typed.', false); return; }
            active.value = active === f.cash ? n.toFixed(2) : String(Math.round(n * 100) / 100);
            show();
        });
    });
})();