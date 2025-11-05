<template>
    <div>
        <canvas ref="chartCanvas"></canvas>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Chart } from 'chart.js/auto';

const chartCanvas = ref(null);

const props = defineProps({
  chartData: {
    type: Object,
    required: true
  },
  chartOptions: {
    type: Object,
    default: () => ({})
  }
});

// Inicializar el gráfico cuando el componente se monta
onMounted(() => {
  const ctx = chartCanvas.value.getContext('2d');
  new Chart(ctx, {
    type: 'bar', // Cambia a 'line', 'pie', etc., según el tipo de gráfico
    data: props.chartData,
    options: props.chartOptions,
  });
});
</script>

<style scoped>
canvas {
  width: 100% !important;
  height: 400px !important;
}
</style>
