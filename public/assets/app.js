document.addEventListener('DOMContentLoaded',()=>{
  const themeButton=document.querySelector('[data-theme-toggle]');
  const updateThemeButton=()=>{
    const dark=document.documentElement.dataset.theme==='dark';
    if(themeButton){themeButton.setAttribute('aria-label',dark?'Activer le mode clair':'Activer le mode sombre');themeButton.setAttribute('aria-pressed',String(dark));themeButton.title=dark?'Passer en mode clair':'Passer en mode sombre';themeButton.querySelector('[data-theme-icon]').textContent=dark?'☀':'☾';}
  };
  updateThemeButton();
  themeButton?.addEventListener('click',()=>{
    const next=document.documentElement.dataset.theme==='dark'?'light':'dark';
    document.documentElement.dataset.theme=next;
    try{localStorage.setItem('stockpilot-theme',next)}catch(e){}
    updateThemeButton();
  });
  const sidebar=document.querySelector('.sidebar');
  const mobileMenu=document.querySelector('[data-menu]');
  mobileMenu?.addEventListener('click',()=>{const open=sidebar?.classList.toggle('open');mobileMenu.setAttribute('aria-expanded',String(!!open));});
  const shell=document.querySelector('.app-shell');
  const collapseButton=document.querySelector('[data-sidebar-toggle]');
  try{if(localStorage.getItem('restaurant365-sidebar')==='collapsed')shell?.classList.add('sidebar-collapsed')}catch(e){}
  collapseButton?.addEventListener('click',()=>{
    const collapsed=shell?.classList.toggle('sidebar-collapsed');
    collapseButton.setAttribute('aria-label',collapsed?'Déployer le menu':'Rétracter le menu');
    collapseButton.title=collapsed?'Déployer le menu':'Rétracter le menu';
    try{localStorage.setItem('restaurant365-sidebar',collapsed?'collapsed':'expanded')}catch(e){}
  });
  document.addEventListener('click',e=>{
    const opener=e.target.closest('[data-dialog-open]');
    if(opener){
      const dialog=document.getElementById(opener.dataset.dialogOpen);
      if(opener.dataset.payload){
        const data=JSON.parse(opener.dataset.payload);
        Object.entries(data).forEach(([key,value])=>{const field=dialog?.querySelector(`[name="${key}"]`);if(field){if(field.type==='checkbox')field.checked=!!value;else field.value=value??''}});
        const form=dialog?.querySelector('form'); if(form&&data.action)form.action=data.action;
      }
      dialog?.showModal();
    }
    if(e.target.closest('[data-dialog-close]'))e.target.closest('dialog')?.close();
    const add=e.target.closest('[data-add-row]');
    if(add){
      const target=document.querySelector(add.dataset.addRow), template=document.querySelector(add.dataset.template);
      if(target&&template)target.append(template.content.cloneNode(true));
    }
    if(e.target.closest('[data-remove-row]'))e.target.closest('.repeater-row')?.remove();
  });
  document.querySelectorAll('dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close()}));
});
