document.addEventListener('DOMContentLoaded', function () {
    const servingInput = document.getElementById('servingCount');
    if (!servingInput) return;

    const baseServings = parseFloat(servingInput.dataset.baseServings) || 4;
    const rows = document.querySelectorAll('.ingredient-row');
    const estimatedTotalEl = document.getElementById('estimatedBudget');

    function updateCalculator() {
        let servings = parseInt(servingInput.value, 10);
        if (isNaN(servings) || servings < 1) {
            servings = 1;
            servingInput.value = 1;
        }

        const ratio = servings / baseServings;
        let totalBudget = 0;

        rows.forEach((row) => {
            const qtyPerServing = parseFloat(row.dataset.qtyPerServing) || 0;
            const unit = row.dataset.unit || '';
            const productPrice = parseFloat(row.dataset.productPrice) || 0;
            const packSizeText = row.dataset.packSize || '';
            const checkbox = row.querySelector('.product-check');

            // Required ingredient quantity for selected servings
            const neededQty = (qtyPerServing * ratio).toFixed(2).replace(/\.00$/, '');
            const qtyDisplay = row.querySelector('.needed-qty');
            if (qtyDisplay) {
                qtyDisplay.textContent = `${neededQty} ${unit}`;
            }

            // Estimate packs needed if pack size starts with a number (e.g., "1 kg Pack", "100 g Jar")
            let packsNeeded = Math.max(1, Math.ceil(ratio));
            const match = packSizeText.match(/^(\d+(\.\d+)?)\s*(kg|g|ml|l|litre)/i);
            if (match) {
                const packVal = parseFloat(match[1]);
                const packUnit = match[3].toLowerCase();

                let neededInBase = qtyPerServing * ratio;
                let packInBase = packVal;

                if (unit.toLowerCase() === 'g' && packUnit === 'kg') {
                    neededInBase = neededInBase / 1000;
                } else if (unit.toLowerCase() === 'kg' && packUnit === 'g') {
                    packInBase = packInBase / 1000;
                } else if (unit.toLowerCase() === 'ml' && (packUnit === 'l' || packUnit === 'litre')) {
                    neededInBase = neededInBase / 1000;
                } else if ((unit.toLowerCase() === 'l' || unit.toLowerCase() === 'litre') && packUnit === 'ml') {
                    packInBase = packInBase / 1000;
                }

                if (packInBase > 0 && neededInBase > 0) {
                    packsNeeded = Math.max(1, Math.ceil(neededInBase / packInBase));
                }
            }

            const rowCost = packsNeeded * productPrice;
            const packQtyInput = row.querySelector('.pack-qty-input');
            const rowCostEl = row.querySelector('.row-cost');

            if (packQtyInput) {
                packQtyInput.value = packsNeeded;
            }
            if (rowCostEl) {
                rowCostEl.textContent = `৳${rowCost.toFixed(2)}`;
            }
            if (checkbox && checkbox.checked) {
                totalBudget += rowCost;
            }
        });

        if (estimatedTotalEl) {
            estimatedTotalEl.textContent = `৳${totalBudget.toFixed(2)}`;
        }
    }

    servingInput.addEventListener('input', updateCalculator);
    servingInput.addEventListener('change', updateCalculator);

    document.querySelectorAll('.product-check, .pack-qty-input').forEach((el) => {
        el.addEventListener('change', updateCalculator);
        el.addEventListener('input', updateCalculator);
    });

    updateCalculator();
});