
#include <cstdint>

#include "hardware/pio.h"

#include "rgb_led.h"
#include "hardware_constants.h"
namespace hwc = hardware_constants;

#include "ws2812.pio.h"

namespace {
    bool initialized{false};

    PIO pio = pio0;
    uint sm;
    uint offset;
}

hardware::rgb_led::rgb_led(){
    if (!initialized){
        sm = pio_claim_unused_sm(pio, true);

        offset = pio_add_program(pio, &ws2812_program);

        ws2812_program_init(
            pio,
            sm,
            offset,
            hwc::RGB_LED_PIN,
            800000,
            false
        );

        initialized = true;
    }
}

void hardware::rgb_led::set_colour(
    std::uint8_t red,
    std::uint8_t green,
    std::uint8_t blue
){
    if (!initialized){
        return;
    }

    std::uint32_t colour =
        (static_cast<std::uint32_t>(red) << 8) |
        (static_cast<std::uint32_t>(green) << 16) |
        static_cast<std::uint32_t>(blue);

    pio_sm_put_blocking(pio, sm, colour << 8u);
}
