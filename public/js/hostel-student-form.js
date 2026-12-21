(function () {
    const form = document.getElementById('student-hostel-form');
    const checkIn = document.getElementById('check_in_date');
    const checkOut = document.getElementById('check_out_date');
    const checkInTime = document.getElementById('check_in_time');
    const checkOutTime = document.getElementById('check_out_time');
    if (!form) return;

    function syncCheckoutMin() {
        if (!checkIn?.value || !checkOut) return;
        checkOut.min = checkIn.value;
        if (checkOut.value && checkOut.value < checkIn.value) checkOut.value = checkIn.value;
    }

    checkIn?.addEventListener('change', syncCheckoutMin);
    syncCheckoutMin();

    function stayIsLongEnough() {
        if (!checkIn?.value || !checkOut?.value || !checkInTime?.value || !checkOutTime?.value) return true;
        const start = new Date(`${checkIn.value}T${checkInTime.value}`);
        const end = new Date(`${checkOut.value}T${checkOutTime.value}`);
        return (end - start) / 60000 >= 60;
    }

    form.addEventListener('input', (event) => {
        if (event.target === checkOutTime) checkOutTime.setCustomValidity('');
        if (event.target.classList?.contains('is-invalid') && event.target.checkValidity()) {
            event.target.classList.remove('is-invalid');
        }
    });

    let submitting = false;
    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        if (checkOutTime && !stayIsLongEnough()) {
            event.preventDefault();
            checkOutTime.setCustomValidity('Check-out must be at least 60 minutes after check-in.');
            checkOutTime.reportValidity();
            return;
        }
        submitting = true;
        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'Submitting…';
        }
    });

    form.querySelector('.is-invalid')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
})();
