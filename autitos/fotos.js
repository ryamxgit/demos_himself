// Reduce cada foto en el celular antes de subirla (evita el límite de subida de PHP)
document.querySelectorAll('input[type=file]').forEach(input => {
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) return;
    const boton = input.form.querySelector('button');
    boton.disabled = true;
    try {
      const img = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const k = Math.min(1, 1600 / Math.max(img.width, img.height));
      const c = document.createElement('canvas');
      c.width = Math.round(img.width * k);
      c.height = Math.round(img.height * k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      const blob = await new Promise(ok => c.toBlob(ok, 'image/jpeg', 0.85));
      const dt = new DataTransfer();
      dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
      input.files = dt.files;
    } catch (e) { console.warn('No se pudo reducir la foto', e); }
    boton.disabled = false;
  });
});
