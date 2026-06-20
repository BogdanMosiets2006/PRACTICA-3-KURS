<template>
  <div class="energy-app">
    <h1>Производство электроэнергии (Вариант 6)</h1>

    <div v-if="errorMessage" class="error-banner">
      ⚠ {{ errorMessage }}
      <button class="retry-btn" @click="loadRows">Повторить</button>
    </div>

    <!-- Сортировка -->
    <section class="panel">
      <h2>Сортировка</h2>
      <select v-model="sortBy">
        <option value="id">ID</option>
        <option value="region">Регион</option>
        <option value="country">Страна</option>
        <option value="year_2000">2000</option>
        <option value="year_2005">2005</option>
        <option value="year_2010">2010</option>
      </select>
      <select v-model="order">
        <option value="asc">по возрастанию</option>
        <option value="desc">по убыванию</option>
      </select>
      <button @click="loadRows">Применить</button>
      <button @click="exportCsv">Сохранить результаты в файл</button>
    </section>

    <!-- Таблица -->
    <table class="data-table">
      <thead>
        <tr>
          <th><input type="checkbox" @change="toggleAll($event)" /></th>
          <th>Регион</th>
          <th>Страна</th>
          <th>2000</th>
          <th>2005</th>
          <th>2010</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="row.id">
          <td><input type="checkbox" v-model="selectedIds" :value="row.id" /></td>
          <td>{{ row.region }}</td>
          <td>{{ row.country }}</td>
          <td>{{ row.year_2000 }}</td>
          <td>{{ row.year_2005 }}</td>
          <td>{{ row.year_2010 }}</td>
          <td>
            <button @click="startEdit(row)">Изм.</button>
          </td>
        </tr>
      </tbody>
    </table>
    <button :disabled="!selectedIds.length" @click="deleteSelected">
      Удалить выбранные
    </button>

    <!-- Добавление / редактирование -->
    <section class="panel">
      <h2>{{ editingId ? 'Редактирование записи' : 'Добавление записи' }}</h2>
      <form @submit.prevent="saveRow">
        <input v-model="form.region" placeholder="Регион" required />
        <input v-model="form.country" placeholder="Страна" required />
        <input v-model.number="form.year_2000" type="number" step="0.1" placeholder="2000" required />
        <input v-model.number="form.year_2005" type="number" step="0.1" placeholder="2005" required />
        <input v-model.number="form.year_2010" type="number" step="0.1" placeholder="2010" required />
        <button type="submit">{{ editingId ? 'Сохранить' : 'Добавить' }}</button>
        <button v-if="editingId" type="button" @click="resetForm">Отмена</button>
      </form>
    </section>

    <!-- Итоги -->
    <section class="panel">
      <h2>Итоговые показатели</h2>
      <button @click="loadTotals">Рассчитать</button>
      <div v-if="totals">
        <p>Сумма: 2000 — {{ totals.sum.year_2000 }}, 2005 — {{ totals.sum.year_2005 }}, 2010 — {{ totals.sum.year_2010 }}</p>
        <p>Среднее: 2000 — {{ totals.avg.year_2000 }}, 2005 — {{ totals.avg.year_2005 }}, 2010 — {{ totals.avg.year_2010 }}</p>
      </div>
    </section>

    <!-- Задание 1 -->
    <section class="panel">
      <h2>Задание 1: максимальный абсолютный прирост 2000-2005</h2>
      <button @click="loadTask1">Выполнить</button>
      <p v-if="task1Result">
        {{ task1Result.country }} ({{ task1Result.region }}): +{{ task1Result.growth_2000_2005 }}
      </p>
      <p v-if="task1Error" class="hint">{{ task1Error }}</p>
    </section>

    <!-- Задание 2 -->
    <section class="panel">
      <h2>Задание 2: страны, где производство не превысило Z</h2>
      <input v-model.number="zValue" type="number" step="0.1" placeholder="Введите Z" />
      <button @click="loadTask2">Выполнить</button>
      <p v-if="task2Searched && task2Result.length === 0" class="hint">Подходящих стран не найдено.</p>
      <ul>
        <li v-for="row in task2Result" :key="row.id">{{ row.country }} ({{ row.region }})</li>
      </ul>
    </section>

    <!-- Задание 3 -->
    <section class="panel">
      <h2>Задание 3: прирост производства электроэнергии &gt; 30%</h2>
      <button @click="loadTask3">Выполнить</button>
      <p v-if="task3Searched && task3Result.length === 0" class="hint">Подходящих стран не найдено.</p>
      <ul>
        <li v-for="row in task3Result" :key="row.country">
          {{ row.country }} ({{ row.region }}): +{{ row.growth_percent }}%
        </li>
      </ul>
    </section>

    <!-- График (для оценки "отлично") -->
    <section class="panel">
      <h2>Графическое представление</h2>
      <canvas ref="chartCanvas" width="600" height="300"></canvas>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick } from 'vue'
import Chart from 'chart.js/auto'

const API = '/api/energy'

const rows = ref([])
const sortBy = ref('id')
const order = ref('asc')
const selectedIds = ref([])

const emptyForm = () => ({ region: '', country: '', year_2000: null, year_2005: null, year_2010: null })
const form = ref(emptyForm())
const editingId = ref(null)

const totals = ref(null)
const task1Result = ref(null)
const task1Error = ref('')
const zValue = ref(0)
const task2Result = ref([])
const task2Searched = ref(false)
const task3Result = ref([])
const task3Searched = ref(false)

const errorMessage = ref('')

const chartCanvas = ref(null)
let chartInstance = null

function describeError(e) {
  return 'Не удалось получить данные с сервера. Проверьте, что Laravel-сервер запущен (php artisan serve), и что VPN/прокси не блокирует localhost.'
}

async function loadRows() {
  try {
    errorMessage.value = ''
    const res = await fetch(`${API}?sort_by=${sortBy.value}&order=${order.value}`)
    if (!res.ok) throw new Error('HTTP ' + res.status)
    rows.value = await res.json()
    selectedIds.value = []
    renderChart()
  } catch (e) {
    errorMessage.value = describeError(e)
  }
}

function toggleAll(e) {
  selectedIds.value = e.target.checked ? rows.value.map(r => r.id) : []
}

function startEdit(row) {
  editingId.value = row.id
  form.value = { region: row.region, country: row.country, year_2000: row.year_2000, year_2005: row.year_2005, year_2010: row.year_2010 }
}

function resetForm() {
  editingId.value = null
  form.value = emptyForm()
}

async function saveRow() {
  try {
    errorMessage.value = ''
    if (editingId.value) {
      const res = await fetch(`${API}/${editingId.value}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form.value),
      })
      if (!res.ok) throw new Error('HTTP ' + res.status)
    } else {
      const res = await fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form.value),
      })
      if (!res.ok) throw new Error('HTTP ' + res.status)
    }
    resetForm()
    await loadRows()
  } catch (e) {
    errorMessage.value = 'Не удалось сохранить запись. ' + describeError(e)
  }
}

async function deleteSelected() {
  try {
    errorMessage.value = ''
    const res = await fetch(API, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids: selectedIds.value }),
    })
    if (!res.ok) throw new Error('HTTP ' + res.status)
    await loadRows()
  } catch (e) {
    errorMessage.value = 'Не удалось удалить записи. ' + describeError(e)
  }
}

function exportCsv() {
  window.location.href = `${API}/export?sort_by=${sortBy.value}&order=${order.value}`
}

async function loadTotals() {
  try {
    errorMessage.value = ''
    const res = await fetch(`${API}/totals`)
    if (!res.ok) throw new Error('HTTP ' + res.status)
    totals.value = await res.json()
  } catch (e) {
    errorMessage.value = describeError(e)
  }
}

async function loadTask1() {
  try {
    errorMessage.value = ''
    task1Error.value = ''
    const res = await fetch(`${API}/task1`)
    if (res.status === 404) {
      task1Result.value = null
      task1Error.value = 'Нет данных для расчёта.'
      return
    }
    if (!res.ok) throw new Error('HTTP ' + res.status)
    task1Result.value = await res.json()
  } catch (e) {
    errorMessage.value = describeError(e)
  }
}

async function loadTask2() {
  try {
    errorMessage.value = ''
    const res = await fetch(`${API}/task2?z=${zValue.value}`)
    if (!res.ok) throw new Error('HTTP ' + res.status)
    task2Result.value = await res.json()
    task2Searched.value = true
  } catch (e) {
    errorMessage.value = describeError(e)
  }
}

async function loadTask3() {
  try {
    errorMessage.value = ''
    const res = await fetch(`${API}/task3`)
    if (!res.ok) throw new Error('HTTP ' + res.status)
    task3Result.value = await res.json()
    task3Searched.value = true
  } catch (e) {
    errorMessage.value = describeError(e)
  }
}

function renderChart() {
  nextTick(() => {
    if (!chartCanvas.value) return
    if (chartInstance) chartInstance.destroy()
    chartInstance = new Chart(chartCanvas.value, {
      type: 'bar',
      data: {
        labels: rows.value.map(r => r.country),
        datasets: [
          { label: '2000', data: rows.value.map(r => r.year_2000) },
          { label: '2005', data: rows.value.map(r => r.year_2005) },
          { label: '2010', data: rows.value.map(r => r.year_2010) },
        ],
      },
      options: { responsive: true },
    })
  })
}

watch([sortBy, order], loadRows)
onMounted(loadRows)
</script>

<style scoped>
.energy-app {
  max-width: 900px;
  margin: 0 auto;
  padding: 24px 16px;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  color: #1e293b;
}

h1 { font-size: 22px; margin-bottom: 8px; }
h2 { font-size: 16px; margin: 0 0 10px 0; color: #334155; }

.panel {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 16px;
  margin: 16px 0;
  background: #fff;
  box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
}
.data-table th, .data-table td {
  border: 1px solid #e2e8f0;
  padding: 8px 12px;
  text-align: left;
}
.data-table th {
  background: #f1f5f9;
  font-weight: 600;
}
.data-table tr:hover td { background: #f8fafc; }

input[type="text"], input[type="number"], select {
  margin: 4px;
  padding: 8px 10px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 14px;
}
input:focus, select:focus {
  outline: none;
  border-color: #6366f1;
  box-shadow: 0 0 0 2px rgba(99,102,241,0.15);
}

button {
  margin: 4px;
  padding: 8px 16px;
  border: none;
  border-radius: 6px;
  background: #6366f1;
  color: #fff;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.15s ease, transform 0.05s ease;
}
button:hover { background: #4f46e5; }
button:active { transform: scale(0.97); }
button:disabled {
  background: #cbd5e1;
  cursor: not-allowed;
}

/* Кнопка "Изм." в таблице — менее акцентная */
.data-table button {
  background: #e2e8f0;
  color: #334155;
  padding: 4px 10px;
  font-size: 13px;
}
.data-table button:hover { background: #cbd5e1; }

/* Кнопка отмены редактирования — нейтральная */
form button[type="button"] {
  background: #e2e8f0;
  color: #334155;
}
form button[type="button"]:hover { background: #cbd5e1; }

ul { padding-left: 20px; }
li { margin: 4px 0; }

.error-banner {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  border-radius: 8px;
  padding: 12px 14px;
  margin-bottom: 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 14px;
}
.retry-btn {
  background: #dc2626;
  margin: 0;
  padding: 6px 12px;
  font-size: 13px;
}
.retry-btn:hover { background: #b91c1c; }

.hint {
  color: #64748b;
  font-size: 13px;
  font-style: italic;
  margin: 6px 0 0 0;
}
</style>
