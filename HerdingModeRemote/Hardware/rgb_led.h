#ifndef RGB_LED_H
#define RGB_LED_H
#include <cstdint>

namespace hardware{
    class rgb_led{
        public:
            rgb_led();
            ~rgb_led() = default;
            static void set_colour(
                std::uint8_t red,
                std::uint8_t green,
                std::uint8_t blue
            );
    };
}
#endif