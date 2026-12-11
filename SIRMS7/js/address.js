
// js/address.js — Week 11: dependent permanent-address dropdowns.

document.addEventListener('DOMContentLoaded', function () {
    const dzongkhag = document.getElementById('dzongkhag_id');
    const gewog = document.getElementById('gewog_id');
    const village = document.getElementById('village_id');
    const addressMessage = document.getElementById('address_message');

    if (!dzongkhag || !gewog || !village || !addressMessage) {
        return;
    }

    // ---------- A. A Dzongkhag was chosen -> load its Gewogs
    dzongkhag.addEventListener('change', async function () {
        // Reset the Gewog box
        gewog.innerHTML = '';

        const firstGewog = document.createElement('option');
        firstGewog.value = '';
        firstGewog.textContent = '-- Choose a Gewog --';
        gewog.append(firstGewog);
        gewog.disabled = true;

        // Reset the Village box
        village.innerHTML = '';

        const firstVillage = document.createElement('option');
        firstVillage.value = '';
        firstVillage.textContent = '-- Choose a Gewog first --';
        village.append(firstVillage);
        village.disabled = true;

        // B2. Remember which Dzongkhag we asked about
        const chosen = dzongkhag.value;

        if (chosen === '') {
            addressMessage.textContent = '';
            return;
        }

        // B3. Ask the API for this Dzongkhag's Gewogs
        addressMessage.textContent = 'Loading Gewogs...';

        try {
            const url = 'api/gewogs.php?dzongkhag_id='
                + encodeURIComponent(chosen);

            const response = await fetch(url);
            const answer = await response.json();

            // Ignore an old answer if the user changed the box
            if (chosen !== dzongkhag.value) {
                return;
            }

            if (!answer.ok) {
                addressMessage.textContent = answer.error;
                return;
            }

            // B4. One option per Gewog
            for (const item of answer.data) {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                gewog.append(option);
            }

            gewog.disabled = false;
            addressMessage.textContent = '';

        } catch (error) {
            addressMessage.textContent =
                'Could not load the Gewogs. Please try again.';
        }
    });

    // ---------- C. A Gewog was chosen -> load its Villages
    gewog.addEventListener('change', async function () {
        // C1. Reset the Village box
        village.innerHTML = '';

        const firstVillage = document.createElement('option');
        firstVillage.value = '';
        firstVillage.textContent = '-- Choose a Village --';
        village.append(firstVillage);
        village.disabled = true;

        const chosen = gewog.value;

        if (chosen === '') {
            addressMessage.textContent = '';
            return;
        }

        // C2. Ask the API for this Gewog's Villages
        addressMessage.textContent = 'Loading Villages...';

        try {
            const url = 'api/villages.php?gewog_id='
                + encodeURIComponent(chosen);

            const response = await fetch(url);
            const answer = await response.json();

            // Ignore an old answer if the user changed the box
            if (chosen !== gewog.value) {
                return;
            }

            if (!answer.ok) {
                addressMessage.textContent = answer.error;
                return;
            }

            // C3. One option per Village
            for (const item of answer.data) {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                village.append(option);
            }

            village.disabled = false;
            addressMessage.textContent = '';

        } catch (error) {
            addressMessage.textContent =
                'Could not load the Villages. Please try again.';
        }
    });
});
