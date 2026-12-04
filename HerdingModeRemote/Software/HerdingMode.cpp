#include <string>
#include <cstdint>
#include <iostream>

#include "HerdingMode.h"
namespace sw = software;

sw::HerdingMode::HerdingMode(std::string& name, std::uint16_t& height)
    : name_{name}, height_{height}
{
    std::cout << "Herding mode: " << name_ << ", initialised with height: " << height_;
}