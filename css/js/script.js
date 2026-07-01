function initDB() {
  if (!localStorage.getItem('ceramo_users')) {
    const users = [
      { id: 1, name: 'Анна Смирнова', email: 'anna@mail.ru', password: '123456', role: 'admin', phone: '+7(999)111-22-33', created_at: '2024-01-10' },
      { id: 2, name: 'Мария Иванова', email: 'maria@mail.ru', password: '123456', role: 'user', phone: '+7(999)444-55-66', created_at: '2024-02-15' },
      { id: 3, name: 'Олег Петров', email: 'oleg@mail.ru', password: '123456', role: 'user', phone: '+7(999)777-88-99', created_at: '2024-03-20' }
    ];
    localStorage.setItem('ceramo_users', JSON.stringify(users));
  }

  if (!localStorage.getItem('ceramo_workshops')) {
    const workshops = [
      { id: 1, title: 'Гончарный круг. Начало', type: 'Гончарный круг', description: 'Базовый мастер-класс для начинающих', duration: 120, price: 2500, max_participants: 8, master: 'Елена Козлова' },
      { id: 2, title: 'Ручная лепка: кружка', type: 'Ручная лепка', description: 'Создание авторской кружки вручную', duration: 90, price: 2000, max_participants: 10, master: 'Дмитрий Лисов' },
      { id: 3, title: 'Роспись глазурями', type: 'Роспись керамики', description: 'Декорирование готовых изделий глазурями', duration: 60, price: 1500, max_participants: 12, master: 'Елена Козлова' },
      { id: 4, title: 'Корпоративный мастер-класс', type: 'Корпоратив', description: 'Творческая встреча для компаний', duration: 180, price: 3500, max_participants: 20, master: 'Дмитрий Лисов' },
      { id: 5, title: 'Лепка: вазочки и декор', type: 'Ручная лепка', description: 'Создание декоративных изделий', duration: 90, price: 2200, max_participants: 8, master: 'Елена Козлова' },
      { id: 6, title: 'Гончарный круг. Продвинутый', type: 'Гончарный круг', description: 'Для тех, кто уже пробовал круг', duration: 150, price: 3000, max_participants: 6, master: 'Дмитрий Лисов' }
    ];
    localStorage.setItem('ceramo_workshops', JSON.stringify(workshops));
  }

  if (!localStorage.getItem('ceramo_schedule')) {
    const schedule = [
      { id: 1, workshop_id: 1, date: '2025-07-05', time: '10:00', seats_left: 3 },
      { id: 2, workshop_id: 1, date: '2025-07-08', time: '14:00', seats_left: 5 },
      { id: 3, workshop_id: 2, date: '2025-07-06', time: '11:00', seats_left: 7 },
      { id: 4, workshop_id: 3, date: '2025-07-07', time: '16:00', seats_left: 10 },
      { id: 5, workshop_id: 5, date: '2025-07-10', time: '13:00', seats_left: 4 },
      { id: 6, workshop_id: 6, date: '2025-07-12', time: '10:00', seats_left: 2 }
    ];
    localStorage.setItem('ceramo_schedule', JSON.stringify(schedule));
  }

  if (!localStorage.getItem('ceramo_bookings')) {
    const bookings = [
      { id: 1, user_id: 2, schedule_id: 1, status: 'confirmed', created_at: '2024-06-01', work_result: 'Кружка в форме чаши' },
      { id: 2, user_id: 2, schedule_id: 3, status: 'completed', created_at: '2024-05-20', work_result: 'Расписная тарелка' },
      { id: 3, user_id: 3, schedule_id: 2, status: 'confirmed', created_at: '2024-06-10', work_result: '' },
      { id: 4, user_id: 1, schedule_id: 4, status: 'completed', created_at: '2024-04-15', work_result: 'Набор ваз' }
    ];
    localStorage.setItem('ceramo_bookings', JSON.stringify(bookings));
  }

  if (!localStorage.getItem('ceramo_reviews')) {
    const reviews = [
      { id: 1, user_id: 2, workshop_id: 1, rating: 5, text: 'Невероятный опыт! Мастер очень терпелив, атмосфера уютная. Обязательно вернусь!', created_at: '2024-05-25' },
      { id: 2, user_id: 3, workshop_id: 2, rating: 5, text: 'Отличный мастер-класс для начинающих. Узнал много нового о лепке.', created_at: '2024-06-01' },
      { id: 3, user_id: 1, workshop_id: 3, rating: 4, text: 'Очень понравилась роспись глазурями, жаль что мало времени.', created_at: '2024-04-20' }
    ];
    localStorage.setItem('ceramo_reviews', JSON.stringify(reviews));
  }
}

function getCurrentUser() {
  const u = sessionStorage.getItem('ceramo_current_user');
  return u ? JSON.parse(u) : null;
}

function logout() {
  sessionStorage.removeItem('ceramo_current_user');
  window.location.href = 'index.html';
}

function updateHeader() {
  const user = getCurrentUser();
  const navBtns = document.querySelector('.nav-buttons');
  if (!navBtns) return;

  if (user) {
    let adminLink = user.role === 'admin' ? `<a href="admin.html" class="btn btn-outline">Админ-панель</a>` : '';
    navBtns.innerHTML = `
      ${adminLink}
      <a href="profile.html" class="btn btn-outline">👤 ${user.name.split(' ')[0]}</a>
      <button class="btn" onclick="logout()">Выйти</button>
    `;
  }
}

function updateBookingButtons() {
  const user = getCurrentUser();
  if (!user) return;

  document.querySelectorAll('a[href="register.html"]').forEach(link => {
    const text = link.textContent.trim().toLowerCase();
    const isCtaBtn = ['записаться', 'стать участником', 'записаться на мастер-класс', 'начать'].some(t => text.includes(t));
    if (isCtaBtn) {
      link.href = 'profile.html';
    }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initDB();
  updateHeader();
  updateBookingButtons();
});
