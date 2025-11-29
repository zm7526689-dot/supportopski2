// assets/js/main.js
// دوال مساعدة للـ AJAX و إدارة المودالات والعرض الديناميكي
document.addEventListener('DOMContentLoaded', ()=>{

  // fetchJSON helper
  async function fetchJSON(url, opts){
    const r = await fetch(url, opts);
    if(!r.ok) throw new Error('Network response was not ok');
    const json = await r.json();
    return json;
  }

  // --- ADMIN: تحميل التذاكر بحسب الفلتر ---
  window.loadTickets = async function(params = {}) {
    const q = new URLSearchParams({action:'list', ...params});
    try {
      const data = await fetchJSON('api/tickets.php?'+q.toString());
      const tbody = document.querySelector('#ticketsTableBody');
      tbody.innerHTML = '';
      data.forEach(t => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><a href="#" class="ticket-link" data-id="${t.id}">#${t.id}</a></td>
          <td>${escapeHtml(t.client_name||'')}</td>
          <td>${escapeHtml(t.phone||'')}</td>
          <td>${escapeHtml(t.device)}</td>
          <td>${escapeHtml(t.model||'')}</td>
          <td>${escapeHtml(t.code||'')}</td>
          <td>${escapeHtml(t.assigned_to||'-')}</td>
          <td>${t.status=='open'?'<span class="badge bg-warning text-dark">مفتوحة</span>':'<span class="badge bg-success">محلولة</span>'}</td>
          <td>${escapeHtml(t.created_at)}</td>
        `;
        tbody.appendChild(tr);
      });
      // attach detail listeners
      document.querySelectorAll('.ticket-link').forEach(a=>{
        a.onclick = (e)=>{
          e.preventDefault();
          showTicketModal(a.dataset.id);
        };
      });
    } catch (err) {
      console.error(err);
      alert('فشل جلب التذاكر');
    }
  };

  // --- Show ticket details modal ---
  window.showTicketModal = async function(id){
    try {
      const data = await fetchJSON('api/tickets.php?action=detail&id='+encodeURIComponent(id));
      const mBody = document.querySelector('#ticketDetailModal .modal-body');
      // بناء تفاصيل التذكرة
      let html = `
        <p><strong>تذكرة #${data.id}</strong></p>
        <p><strong>العميل:</strong> ${escapeHtml(data.client_name||'-')} — ${escapeHtml(data.phone||'')}</p>
        <p><strong>الجهاز:</strong> ${escapeHtml(data.device)} | <strong>الموديل:</strong> ${escapeHtml(data.model||'')}</p>
        <p><strong>كود:</strong> ${escapeHtml(data.code||'-')}</p>
        <p><strong>الوصف:</strong><br>${nl2br(escapeHtml(data.description||''))}</p>
        <p><strong>الحالة:</strong> ${data.status}</p>
        <p><strong>المهندس:</strong> ${escapeHtml(data.assigned_to||'-')}</p>
        <p><strong>مرفقات:</strong> ${renderFiles(data.file_url)} ${data.audio_note?`<br>🔊 <a href="${data.audio_note}" target="_blank">ملاحظة صوتية</a>`:''}</p>
        <hr>
        <h6>الملاحظات الداخلية</h6>
        <div id="notesList" style="max-height:200px; overflow-y:auto; margin-bottom:0.5rem;"></div>
        <form id="addNoteForm">
          <div class="mb-2">
            <textarea class="form-control" name="note" placeholder="أضف ملاحظة" required></textarea>
            <input type="hidden" name="ticket_id" value="${data.id}" />
          </div>
          <button type="submit" class="btn btn-sm btn-primary">إضافة</button>
        </form>
        <hr>
        <div id="assignArea"></div>
      `;
      mBody.innerHTML = html;

      // تحميل الملاحظات الحالية
      loadNotes(data.id);

      // إعداد إرسال الملاحظة
      const noteForm = document.getElementById('addNoteForm');
      noteForm.onsubmit = async function(e){
        e.preventDefault();
        const fd = new FormData(noteForm);
        try {
          const res = await fetch('api/notes.php?action=add', {method:'POST', body: fd});
          const result = await res.json();
          if(result.success){
            noteForm.reset();
            loadNotes(data.id);
          } else alert(result.error || 'حدث خطأ في إضافة الملاحظة');
        } catch(err){ console.error(err); alert('خطأ في الشبكة'); }
      };

      // عرض النافذة
      const modal = new bootstrap.Modal(document.getElementById('ticketDetailModal'));
      modal.show();
    } catch (err) {
      console.error(err);
      alert('فشل جلب تفاصيل التذكرة');
    }
  };

  // --- تحميل الملاحظات الداخلية ---
  async function loadNotes(ticketId){
    try {
      const res = await fetch('api/notes.php?action=list&ticket_id='+ticketId);
      const notes = await res.json();
      const list = document.getElementById('notesList');
      if(!list) return;
      if(!notes.length){ list.innerHTML = '<p class="text-muted">لا توجد ملاحظات.</p>'; return; }
      list.innerHTML = notes.map(n => `<div class="border-bottom pb-1 mb-1"><strong>${escapeHtml(n.username||'مستخدم')}</strong><br>${escapeHtml(n.note)}</div>`).join('');
    } catch(err){ console.error(err); }
  }

  // --- Helpers ---
  function escapeHtml(s){ if(!s) return ''; return String(s).replace(/[&<>"'`]/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;",'`':'&#x60;'}[c])); }
  function nl2br(s){ return s.replace(/\n/g,'<br>'); }
  function renderFiles(f){
    if(!f) return '-';
    // could be comma separated
    const arr = String(f).split(',');
    return arr.map(u=>`<a href="${u.trim()}" target="_blank">عرض</a>`).join(' | ');
  }

  // --- ENGINEERS MANAGEMENT (Admin Tab) ---
  window.loadEngineers = async function(){
    try {
      const list = await fetchJSON('api/engineers.php?action=list');
      const tbody = document.querySelector('#engineersTableBody');
      tbody.innerHTML = '';
      list.forEach(u=>{
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${escapeHtml(u.username)}</td>
                        <td>${escapeHtml(u.role)}</td>
                        <td><button class="btn btn-sm btn-danger remove-engineer" data-username="${escapeHtml(u.username)}">حذف</button></td>`;
        tbody.appendChild(tr);
      });
      document.querySelectorAll('.remove-engineer').forEach(b=>{
        b.onclick = async ()=> {
          if(!confirm('هل تريد حذف المهندس؟')) return;
          const username = b.dataset.username;
          try {
            const res = await fetchJSON('api/engineers.php?action=delete&username='+encodeURIComponent(username));
            if(res.success){ loadEngineers(); loadTickets(); }
            else alert(res.error || 'خطأ');
          } catch(err){ alert('خطأ في الحذف'); console.error(err); }
        };
      });
    } catch(err){ console.error(err); alert('فشل جلب المهندسين'); }
  };

  // add engineer form
  const addEngForm = document.getElementById('addEngineerForm');
  if(addEngForm) addEngForm.onsubmit = async function(e){
    e.preventDefault();
    const fd = new FormData(addEngForm);
    try {
      const res = await fetch('api/engineers.php?action=add', {method:'POST', body:fd});
      const data = await res.json();
      if(data.success){ addEngForm.reset(); loadEngineers(); alert('تمت الإضافة'); }
      else alert(data.error || 'خطأ');
    } catch(err){ alert('فشل الإضافة'); console.error(err); }
  };

  // --- SUPPORT: Add client via modal form (AJAX) ---
  const addClientForm = document.getElementById('addClientAjaxForm');
  if(addClientForm) addClientForm.onsubmit = async function(e){
    e.preventDefault();
    const fd = new FormData(addClientForm);
    try {
      const res = await fetch('api/clients.php?action=add', {method:'POST', body:fd});
      const data = await res.json();
      if(data.success){
        addClientForm.reset();
        const modal = bootstrap.Modal.getInstance(document.getElementById('addClientModal'));
        modal.hide();
        // if support page has search input, prefill
        const s = document.querySelector('input[name="q"]');
        if(s) s.value = data.client.name;
        alert('تمت إضافة العميل');
      } else alert(data.error || 'خطأ');
    } catch(err){ alert('خطأ في إضافة العميل'); console.error(err); }
  };

  // --- ENGINEER PAGE: filter handlers ---
  const engFilterForm = document.getElementById('engineerFilterForm');
  if(engFilterForm){
    engFilterForm.onsubmit = function(e){
      e.preventDefault();
      const params = Object.fromEntries(new FormData(engFilterForm).entries());
      // show tasks for engineer (or all)
      window.loadEngineerTasks(params);
    };
  }

  // load initial data where applicable
  if(document.getElementById('ticketsSection')) {
    // initial load with no filters
    loadTickets();
  }
  if(document.getElementById('engineersSection')) loadEngineers();
  if(document.getElementById('engineerTasksSection')) {
    // load tasks for current user by default
    const cur = document.getElementById('currentEngineerName');
    const params = {};
    if(cur) params.engineer = cur.value;
    window.loadEngineerTasks(params);
  }

  // loadEngineerTasks implementation
  window.loadEngineerTasks = async function(params = {}){
    try {
      const q = new URLSearchParams({action:'list', ...params});
      const data = await fetchJSON('api/tickets.php?'+q.toString());
      const tbody = document.querySelector('#engineerTasksBody');
      tbody.innerHTML = '';
      data.forEach(t=>{
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><a href="#" class="ticket-link" data-id="${t.id}">#${t.id}</a></td>
                        <td>${escapeHtml(t.client_name||'')}</td>
                        <td>${escapeHtml(t.device)}</td>
                        <td>${escapeHtml(t.model||'')}</td>
                        <td>${escapeHtml(t.assigned_to||'-')}</td>
                        <td>${t.status=='open'?'<span class="badge bg-warning text-dark">مفتوحة</span>':'<span class="badge bg-success">محلولة</span>'}</td>
                        <td>${escapeHtml(t.created_at)}</td>`;
        tbody.appendChild(tr);
      });
      // attach detail links
      document.querySelectorAll('.ticket-link').forEach(a=>{
        a.onclick=(e)=>{ e.preventDefault(); showTicketModal(a.dataset.id); };
      });
    } catch(err){ console.error(err); alert('فشل تحميل مهام المهندس'); }
  };

});