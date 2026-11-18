(() => {
  const root = document.querySelector('.sh-chat');
  if (!root) return;
  const find = selector => root.querySelector(selector);
  const panel = find('#sh-chat-panel'), launch = find('.sh-chat-launch');
  const log = find('[data-log]'), input = find('input'), status = find('[role=status]');
  const topics = find('.sh-chat-topics'), scroll = find('.sh-chat-scroll');
  const key = 'sachhay.support.v1';
  const greeting = 'Xin chào! 📚 Chào mừng bạn đến với nhà sách. Chúng tôi có thể giúp gì cho bạn hôm nay?';
  let history = [], choosingBook = false, pending = false;
  try {
    const saved = JSON.parse(sessionStorage.getItem(key));
    if (Array.isArray(saved)) history = saved.filter(m => m && typeof m.text === 'string' && Number.isFinite(m.at)).slice(-60);
  } catch {}
  function draw(m) {
    const bubble = document.createElement('div');
    bubble.className = 'sh-chat-msg';
    bubble.dataset.side = m.side;
    bubble.append(document.createTextNode(m.text));
    for (const [label,path] of m.links || []) {
      if (!/^\/(?!\/)/.test(path) || path.includes('\\')) continue;
      const a = document.createElement('a');
      a.textContent = label; a.href = path; bubble.append(a);
    }
    const time = document.createElement('time');
    const date = new Date(m.at);
    time.dateTime = date.toISOString();
    time.textContent = (m.side === 'user' ? 'Bạn' : 'Trợ lý tự động') + ' · ' + date.toLocaleTimeString('vi-VN',{hour:'2-digit',minute:'2-digit'});
    bubble.append(time); log.append(bubble);
  }
  history.forEach(draw);
  function add(side,text,links = []) {
    const message = {side,text,links,at:Date.now()};
    history.push(message); history = history.slice(-60);
    try { sessionStorage.setItem(key,JSON.stringify(history)); } catch {}
    draw(message); scroll.scrollTop = scroll.scrollHeight;
  }
  function toggle(open) {
    panel.hidden = !open;
    launch.setAttribute('aria-expanded',String(open));
    if (open) {
      if (!history.length) add('bot',greeting);
      input.focus(); scroll.scrollTop = scroll.scrollHeight;
    } else launch.focus();
  }
  launch.onclick = () => toggle(true);
  find('[data-close]').onclick = find('[data-hide]').onclick = () => toggle(false);
  root.addEventListener('keydown',e => { if(e.key === 'Escape' && !panel.hidden) toggle(false); });
  const faq = {
    staff: ['Bạn có thể gửi lời nhắn cho nhân viên qua biểu mẫu liên hệ. Nhà sách sẽ phản hồi qua email.',[['Gửi lời nhắn cho nhà sách','/about#support-contact']]],
    orders: ['Mở mục đơn hàng để xem các đơn gắn với tài khoản hoặc phiên mua hàng của bạn.',[['Xem đơn hàng của tôi','/orders']]],
    ship: ['Nhà sách giao hàng toàn quốc. Đơn từ 250.000 ₫ được miễn phí vận chuyển. Bạn có thể kiểm tra phí áp dụng trong giỏ hàng.',[['Xem giỏ hàng','/cart']]],
    sale: ['Khám phá các đầu sách đang giảm giá trong danh mục của nhà sách.',[['Xem sách khuyến mãi','/books?sort=sale']]],
    faq: ['Bạn có thể hỏi về phí giao hàng, cách theo dõi đơn, ưu đãi hoặc nhập tên sách để tìm trong kho. Sách lỗi in ấn được hỗ trợ đổi trả trong 7 ngày.',[['Liên hệ đổi trả','/about#support-contact']]],
    books: ['Bạn muốn tìm cuốn nào? Nhập tên sách hoặc một phần tên, ví dụ “Conan”.', [['Khám phá danh mục','/books']]]
  };
  const normalize = text => text.toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d');
  function intent(text) {
    const q = normalize(text);
    for (const [id,pattern] of Object.entries({orders:/don hang|tra cuu don/,ship:/giao hang|van chuyen|ship/,staff:/nhan vien|lien he/,sale:/khuyen mai|uu dai|giam gia/,faq:/doi tra|thuong gap|^chao|^xin chao/,books:/^tu van( chon)? sach$/})) if(pattern.test(q)) return id;
    return null;
  }
  async function answer(text,topic) {
    if (topic) {
      choosingBook = topic === 'books';
      return faq[topic];
    }
    const q = text.replace(/^(tìm sách|tìm truyện|tìm|sách|truyện)\s+/iu,'').trim();
    const link = [['Tìm trong danh mục','/books?q='+encodeURIComponent(q)]];
    if (!choosingBook && !/sách|truyện|tìm/i.test(text)) return ['Mình là trợ lý tự động. Bạn hãy chọn một chủ đề bên dưới để mình hỗ trợ đúng việc.',[]];
    try {
      const res = await fetch('/api/bookbot',{method:'POST',headers:{'Content-Type':'application/json','X-SachHay-Request':'1'},body:JSON.stringify({query:q}),signal:AbortSignal.timeout(7000)});
      if(!res.ok) throw new Error();
      const books = (await res.json()).offers.filter(b => b.available && normalize(b.title).includes(normalize(q))).slice(0,3);
      if(books.length) return ['Mình tìm được những cuốn đang còn hàng sau:',books.map(b => [b.title+' · '+Number(b.price).toLocaleString('vi-VN')+' ₫','/books/'+encodeURIComponent(b.id)])];
      return ['Mình chưa tìm thấy tên sách phù hợp. Bạn thử một từ khóa ngắn hơn nhé.',link];
    } catch {return ['Hiện mình chưa đọc được danh mục. Bạn có thể tìm trực tiếp tại đây.',link];}
  }
  async function send(text,topic) {
    if(!text || pending) return;
    pending = true; input.value = ''; topics.inert = true; find('[type=submit]').disabled = true;
    add('user',text);
    status.textContent = 'Trợ lý tự động đang soạn trả lời…';
    try {
      const [reply] = await Promise.all([answer(text,topic || intent(text)),new Promise(r=>setTimeout(r,300))]);
      add('bot',...reply);
    } finally {status.textContent = '';pending = false;topics.inert = false;find('[type=submit]').disabled = false;}
  }
  topics.addEventListener('click',e => {const b = e.target.closest('[data-topic]');if(b) send(b.textContent.trim(),b.dataset.topic);});
  find('form').addEventListener('submit',e => {e.preventDefault();send(input.value.trim());});
})();
