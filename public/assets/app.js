/* Small client-side helpers. Server-side validation remains authoritative. */
document.addEventListener('DOMContentLoaded', () => {
  const orderForm = document.getElementById('order-form');
  if (orderForm) {
    const quantityInputs = [...orderForm.querySelectorAll('input[name^="quantity["]')];
    const totalLabel = document.getElementById('order-total');
    const updateTotal = () => {
      const total = quantityInputs.reduce((sum, input) => {
        const quantity = Math.max(0, Math.min(50, Number.parseInt(input.value || '0', 10) || 0));
        return sum + quantity * Number(input.dataset.price || 0);
      }, 0);
      totalLabel.textContent = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(total);
    };
    quantityInputs.forEach(input => input.addEventListener('input', updateTotal));
    orderForm.addEventListener('submit', event => {
      const selected = quantityInputs.some(input => Number.parseInt(input.value || '0', 10) > 0);
      if (!selected) {
        event.preventDefault();
        window.alert('Please choose at least one product and quantity.');
      }
      for (const input of quantityInputs) {
        const value = Number.parseInt(input.value || '0', 10);
        if (value < 0 || value > 50) {
          event.preventDefault();
          window.alert('Each product quantity must be between 1 and 50, or left at zero.');
          input.focus();
          return;
        }
      }
    });
    updateTotal();
  }

  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
});
