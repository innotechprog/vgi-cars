(function () {
  const data = window.VGI_REPORTS || {};
  if (typeof ApexCharts === "undefined") {
    return;
  }

  const emptyState = (selector, message) => {
    const node = document.querySelector(selector);
    if (!node) {
      return;
    }
    node.innerHTML = `<div class="text-muted d-flex align-items-center justify-content-center h-100 py-5">${message}</div>`;
  };

  const revenueMonths = data.revenueMonths || { labels: [], revenue: [], sales: [] };
  if (!revenueMonths.labels.length) {
    emptyState("#revenueChart", "No sales in the selected period.");
  } else {
    new ApexCharts(document.querySelector("#revenueChart"), {
      chart: {
        type: "area",
        height: 340,
        toolbar: { show: false },
      },
      series: [
        { name: "Revenue", data: revenueMonths.revenue },
        { name: "Sales", data: revenueMonths.sales },
      ],
      xaxis: {
        categories: revenueMonths.labels,
      },
      dataLabels: { enabled: false },
      stroke: { curve: "smooth", width: 2 },
      colors: ["#4154f1", "#2eca6a"],
      fill: {
        type: "gradient",
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.35,
          opacityTo: 0.05,
          stops: [0, 90, 100],
        },
      },
      yaxis: [
        {
          title: { text: "Revenue (R)" },
          labels: {
            formatter: (value) => Number(value || 0).toLocaleString("en-ZA"),
          },
        },
        {
          opposite: true,
          title: { text: "Sales" },
          labels: {
            formatter: (value) => Math.round(Number(value || 0)),
          },
        },
      ],
      tooltip: {
        shared: true,
        y: {
          formatter: (value, { seriesIndex }) => {
            if (seriesIndex === 0) {
              return `R${Number(value || 0).toLocaleString("en-ZA", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            }
            return `${Math.round(Number(value || 0))} sales`;
          },
        },
      },
    }).render();
  }

  const brands = data.brands || { labels: [], values: [] };
  if (!brands.labels.length) {
    emptyState("#brandChart", "No brand sales yet.");
  } else {
    new ApexCharts(document.querySelector("#brandChart"), {
      chart: {
        type: "donut",
        height: 340,
      },
      labels: brands.labels,
      series: brands.values,
      colors: ["#4154f1", "#ff771d", "#2eca6a"],
      legend: { position: "bottom" },
      dataLabels: {
        formatter: (value) => `${Math.round(value)}%`,
      },
      tooltip: {
        y: {
          formatter: (value) =>
            `R${Number(value || 0).toLocaleString("en-ZA", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`,
        },
      },
    }).render();
  }

  const makesSold = data.makesSold || { labels: [], units: [] };
  if (!makesSold.labels.length) {
    emptyState("#makesChart", "No vehicles sold in this period.");
  } else {
    new ApexCharts(document.querySelector("#makesChart"), {
      chart: {
        type: "bar",
        height: 320,
        toolbar: { show: false },
      },
      plotOptions: {
        bar: {
          borderRadius: 4,
          horizontal: true,
        },
      },
      series: [{ name: "Units sold", data: makesSold.units }],
      xaxis: {
        categories: makesSold.labels,
      },
      colors: ["#2eca6a"],
      dataLabels: { enabled: true },
      tooltip: {
        y: {
          formatter: (value, { dataPointIndex }) => {
            const revenue = (makesSold.revenue || [])[dataPointIndex] || 0;
            return `${value} units · R${Number(revenue).toLocaleString("en-ZA", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
          },
        },
      },
    }).render();
  }
})();
