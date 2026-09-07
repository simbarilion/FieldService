document.querySelectorAll('[data-status-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!navigator.onLine) {
            event.preventDefault();
            alert('Нет связи, статус не изменён');
        }
    });
});

document.querySelectorAll('[data-arrive-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!navigator.onLine) {
            alert('Нет связи, статус не изменён');
            return;
        }

        const submitArrival = (lat, lng) => {
            const latInput = form.querySelector('[name="lat"]');
            const lngInput = form.querySelector('[name="lng"]');

            if (latInput && lngInput && lat != null && lng != null) {
                latInput.value = String(lat);
                lngInput.value = String(lng);
            }

            form.submit();
        };

        if (!navigator.geolocation) {
            submitArrival(null, null);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => submitArrival(position.coords.latitude, position.coords.longitude),
            () => submitArrival(null, null),
            { timeout: 8000 },
        );
    });
});
