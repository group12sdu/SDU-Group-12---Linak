#ifndef BUTTON_ISR_H
#define BUTTON_ISR_H

#include <cstdint>

namespace hardware{
    void button_isr(uint gpio, std::uint32_t events);
}
#endif