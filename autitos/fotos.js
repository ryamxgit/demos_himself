// Reduce cada foto en el celular antes de subirla (evita el límite de subida de PHP)
document.querySelectorAll('input[type=file]').forEach(input => {
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) return;
    const boton = input.form.querySelector('button:not([type=button])');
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
      input.dispatchEvent(new Event('reducida'));
    } catch (e) { console.warn('No se pudo reducir la foto', e); }
    boton.disabled = false;
  });
});

// Vista previa de la foto elegida y, en el celular, botones de cámara y galería
const esTactil = window.matchMedia('(pointer: coarse)').matches;
document.querySelectorAll('input[type=file]').forEach(input => {
  const vista = document.createElement('img');
  vista.alt = 'Foto seleccionada';
  vista.hidden = true;
  vista.style.cssText = 'width:100%;max-width:320px;border-radius:10px';
  input.after(vista);
  input.addEventListener('change', () => {
    if (vista.src) URL.revokeObjectURL(vista.src);
    const file = input.files[0];
    vista.hidden = !file;
    if (file) vista.src = URL.createObjectURL(file);
    else vista.removeAttribute('src');
  });

  if (!esTactil) return;
  // Se oculta sin display:none para que el aviso de "campo obligatorio" siga funcionando
  input.style.cssText = 'position:absolute;width:1px;height:1px;min-height:0;padding:0;opacity:0';
  const botones = document.createElement('div');
  botones.style.cssText = 'display:flex;gap:8px';
  for (const [texto, camara] of [['Tomar foto', true], ['Galería', false]]) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = texto;
    b.style.flex = camara ? '2' : '1';
    b.addEventListener('click', () => {
      if (camara) input.setAttribute('capture', 'environment');
      else input.removeAttribute('capture');
      input.click();
    });
    botones.append(b);
  }
  input.after(botones);
});
