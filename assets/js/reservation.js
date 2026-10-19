document.addEventListener('DOMContentLoaded', () => {
    // Načtení HTML prvků z DOMu
    const checkInInput    = document.getElementById('check_in');
    const checkOutInput   = document.getElementById('check_out');
    const priceSummary    = document.getElementById('price-summary');
    const nightsCount     = document.getElementById('nights-count');
    const totalPriceDisp  = document.getElementById('total-price-display');
    const reservationForm = document.getElementById('reservation-form');

    // Bezpečnostní kontrola – pokud formulář na stránce není, skript se dále nevykoná
    if (!checkInInput || !checkOutInput || !reservationForm) return;

    // Přečtení ceny za noc z data-price atributu formuláře
    const pricePerNight = parseFloat(reservationForm.dataset.price);

    // Funkce pro živý přepočet ceny a počtu nocí
    function calculateLivePrice() {
        const checkInVal  = checkInInput.value;
        const checkOutVal = checkOutInput.value;

        if (checkInVal && checkOutVal) {
            const dateIn  = new Date(checkInVal);
            const dateOut = new Date(checkOutVal);

            // Spočítáme rozdíl jen v případě, že odjezd je až po příjezdu
            if (dateOut > dateIn) {
                const diffTime = dateOut - dateIn;
                const nights   = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const total    = nights * pricePerNight;

                // Vypíšeme spočítané hodnoty do HTML
                nightsCount.textContent = nights;
                totalPriceDisp.textContent = total.toLocaleString('cs-CZ', { 
                    minimumFractionDigits: 2, 
                    maximumFractionDigits: 2 
                });
                
                // Zobrazíme šedý box s výpočtem
                priceSummary.style.display = 'block';
            } else {
                priceSummary.style.display = 'none';
            }
        }
    }

    // Nastavení posluchačů událostí na kalendářová políčka
    checkInInput.addEventListener('change', calculateLivePrice);
    checkOutInput.addEventListener('change', calculateLivePrice);
});