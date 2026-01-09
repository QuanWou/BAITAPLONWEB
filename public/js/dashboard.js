// dashboard.js

document.addEventListener("DOMContentLoaded", () => {
  if (typeof Chart === "undefined") return;

  /* ==============================
     1) LINE: Lượt nộp theo ngày
        chartSubmitDay
     ============================== */
  const elSubmit = document.getElementById("chartSubmitDay");
  if (elSubmit && typeof chartDataSubmitDay !== "undefined") {
    const ctx = elSubmit.getContext("2d");

    new Chart(ctx, {
      type: "line",
      data: {
        labels: chartDataSubmitDay.labels,
        datasets: [
          {
            label: "Lượt nộp",
            data: chartDataSubmitDay.data,
            borderColor: "#FF5C8A",         // hồng
          backgroundColor: "transparent",
            borderWidth: 2,
            tension: 0.35,
            pointRadius: 3,
            pointHoverRadius: 4,
            fill: false,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: {
            grid: {
              color: "rgba(243,244,246,1)",
              display: true,
              drawBorder: false,
            },
            ticks: {
              autoSkip: false,
              maxTicksLimit: 10,
            },
          },
          y: {
            beginAtZero: true,
            grid: {
              display: true,
              drawBorder: false,
            },
            ticks: {
              stepSize: 1,
              precision: 0,
              callback: (v) => (Number.isInteger(v) ? v : null),
            },
          },
        },
      },
    });
  }

  /* ==============================
     2) DONUT: Trạng thái tổng
        chartTrangThai
     ============================== */
  const elDonut = document.getElementById("chartTrangThai");
  if (elDonut && typeof chartDataTrangThai !== "undefined") {
    const statusOrder = ["Đang thực hiện", "Hoàn thành", "Chưa hoàn thành"];
    const statusColor = {
      "Đang thực hiện": "#5d87ff",
      "Hoàn thành": "#13deb9",
      "Chưa hoàn thành": "#fa896b",
    };

    const zipped = chartDataTrangThai.labels.map((l, i) => ({
      label: l,
      value: Number(chartDataTrangThai.data[i] || 0),
    }));

    const ordered = statusOrder.map((name) => {
      const found = zipped.find((z) => z.label === name);
      return { label: name, value: found ? found.value : 0 };
    });

    const ctx = elDonut.getContext("2d");

    new Chart(ctx, {
      type: "doughnut",
      data: {
        labels: ordered.map((o) => o.label),
        datasets: [
          {
            data: ordered.map((o) => o.value),
            backgroundColor: ordered.map((o) => statusColor[o.label]),
            borderWidth: 0,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "70%",
        plugins: {
          legend: {
            position: "right",
            align: "center",
            labels: {
              usePointStyle: true,
              pointStyle: "circle",
              boxWidth: 8,
              padding: 16,
              font: { size: 12 },
            },
          },
          tooltip: {
            backgroundColor: "#ffffff",
            titleColor: "#111827",
            bodyColor: "#4b5563",
            borderColor: "rgba(209,213,219,1)",
            borderWidth: 1,
            padding: 10,
            displayColors: false,
          },
        },
      },
    });
  }

  /* ==============================
     3) BAR: Số SV theo lớp
        chartLopCount
     ============================== */
  const elLopCount = document.getElementById("chartLopCount");
  if (elLopCount && typeof chartDataLopCount !== "undefined") {
    const ctx2 = elLopCount.getContext("2d");

    new Chart(ctx2, {
      type: "bar",
      data: {
        labels: chartDataLopCount.labels,
        datasets: [
          {
            label: "Số sinh viên",
            data: chartDataLopCount.data,
            backgroundColor: "rgba(93, 135, 255, 0.55)",
            borderRadius: 6,
            borderSkipped: false,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: "#ffffff",
            titleColor: "#111827",
            bodyColor: "#4b5563",
            borderColor: "rgba(209,213,219,1)",
            borderWidth: 1,
            padding: 10,
            displayColors: false,
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: "#9ca3af", font: { size: 11 } },
          },
          y: {
            beginAtZero: true,
            grid: { color: "rgba(209,213,219,0.4)", drawBorder: false },
            ticks: {
              stepSize: 1,
              precision: 0,
              color: "#9ca3af",
              font: { size: 9 },
              callback: (v) => (Number.isInteger(v) ? v : null),
            },
          },
        },
        layout: { padding: { top: 4, right: 4, left: 4, bottom: 0 } },
      },
    });
  }
});
